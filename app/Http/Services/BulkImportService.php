<?php

namespace App\Http\Services;

use App\Exceptions\ContabiliumException;
use App\Providers\Addons\Facades\JWTAuth;
use App\Repositories\Mongo\BulkImportMongoRepository;
use App\Repositories\Mssql\BulkImportRepository;
use App\Repositories\Mssql\HeadingRepository;
use App\Repositories\Redis\BulkImportRedis;
use App\Models\Rate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use \App\Traits\CountConceptLog;

class BulkImportService extends Service
{
    public function __construct(public BulkImportRepository $repository){
    }

    use CountConceptLog;

    public function store($payload){
        if($this->running()) throw new ContabiliumException('BULK_IMPORT_RUNNING');
        unset($payload['file']);
        
        $payload = $this->compareCsvWithDatabase($payload);
        $errors = !empty($payload['errors']);
        unset($payload['errors']);
        
        if ($errors) $errors = $this->continueWithoutErrors($payload);

        $this->handleErrorStatus($errors);
        unset($errors);
        
        $this->repository->dropTable();
        $this->repository->createTable();
        
        $this->repository->insertTable(array_values($payload));

        return response()->json($payload, 200);
    }


    public function running() : bool {
        $redis = new BulkImportRedis;
        return $redis->BulkImportRunning();
    }

    /**
     * Get history from mongo
     *
     * @return LengthAwarePaginator
     */
    public function index(): LengthAwarePaginator
    {
        $documents = $this->getHistory()->toArray();

        if ($this->running()) {
            array_unshift($documents,
                    ['running' => 'inProgress',
                     'countImports' => '--/--',
                     'user' => JWTAuth::id(),
                     'country' => JWTAuth::country(),
                     'email' => JWTAuth::emailJwt(),
                     'log' => [],
                     'created_at' => (new BulkImportRedis)->getProcessStartDate()]
                    );
        }
        
        $history = $this->sanitizeHistory($documents);

        return collect($history)->paginate(config('bulkimport.limit'));
    }
    
    private function sanitizeHistory($documents) {
        
        foreach($documents as $key => $document) {
            if(!isset($document['running'])){
                $countConceptStatus = $this->countLog($document['log']);
                $document['countImports'] = ['success' => $countConceptStatus['success'], 'error' => $countConceptStatus['error'], 'of' => $countConceptStatus['of']];
                $document['status'] = ($countConceptStatus['success'] == 0) ? 'error':'complete';
                $document['updated_at'] = Carbon::parse($document['updated_at'])->setTimezone('America/Buenos_Aires')->format('d-m-Y H:i:s');
                $document['created_at'] = Carbon::parse($document['created_at'])->setTimezone('America/Buenos_Aires')->format('d-m-Y H:i:s');
                
                $documents[$key] = $document;
            }
        }
        
        return $documents;
    }

    /**
     * Get history from mongo
     *
     * @return Collection
     */
    private function getHistory(): Collection
    {
        $mongo = new BulkImportMongoRepository;
        return $mongo->getHistory();
    }


    public function getView($queryParams){
        if(!$this->repository->existsTable()) throw new ContabiliumException('BULK_IMPORT_TABLE_NO_EXIST');
        if(isset($queryParams['page']) && $queryParams['page'] == 0) return collect($this->repository->viewErrorCount());
        
        $concepts = $this->repository->getTempData($queryParams);
        $limit = isset($queryParams['limit']) ? $queryParams['limit'] : config('bulkimport.limit');
        
        return collect($this->sanatizeView($concepts))->paginate($limit);
    }

    private function sanatizeView($concepts) {
        $translation = [];
        $map = collect();

        foreach ($concepts as $concept){
            foreach($concept as $key => $value){
                //Eliminar variantes
                if (strpos(strtolower($key), 'variante') !== false|| strpos(strtolower($key), 'atributo') !== false) {
                    unset($concept->{$key});
                }

                //Traducir los nombres
                if ($name = config('bulkimport.concept.mapEng.'.$key)) {
                    if($name == 'RG5329' && in_array($value, ["0","1"])) $value = $value ? 'SI' : 'NO';
                    $translation[$name] = $value;
                }
            }

            if (isset($concept->Errores)) $translation['errors'] = json_decode($concept->Errores,true);
            elseif (empty($concept->Errores) && isset($translation['errors'])) unset($translation['errors']);

            $map->add($translation);
        }

        return $map;
    }


    private function handleErrorStatus(bool $error) : void {
        $redis = new BulkImportRedis;
        if($error){
            $redis->setError();
        }else{
            if($redis->getError())
                $redis->del('job_table_error_'.JWTAuth::country() . '_'.JWTAuth::id());
        }
    }


    private function compareCsvWithDatabase($payload) {
        $withError = $payload['errors'];
        unset($payload['errors']);

        $headingRepository = new HeadingRepository;
        $headings = $headingRepository->getHeadings(null)->select('IDRubro', 'Nombre')->get()->toArray();
        
        $headingName = [];
        $ids = [];
        foreach ($headings as $heading) {
            $headingName[] = $heading['Nombre'];
            $ids[] = $heading['IDRubro'];
        }
        unset($headings, $heading);

        $subHeading = $headingRepository->getSubHeadingsList($ids)->get('Nombre')->toArray();
        $subHeadingNames = array_column($subHeading, 'Nombre');
        unset($subHeading);
        
        $rates = Rate::select(['Iva', 'IvaDetalle'])->get()->toArray(); //Cargo los detalles Iva
        
        $ivaDetail = [];
        //Convertir DetalleIva a minusculas
        foreach ($rates as $item) {
            $ivaDetail[(string)$item['Iva']][] = mb_strtolower($item['IvaDetalle'], 'UTF-8');
        }
        unset($rates);

        $response = [];
        foreach ($payload as $concepts) {
            $errors = [];
            
            if(isset($concepts['Rubro']) && !in_array($concepts["Rubro"], $headingName)){
                $errors["heading"] = ['code' => 'HEADING_ERROR'];
            }
                
            if(isset($concepts['SubRubro']) && !in_array($concepts["SubRubro"], $subHeadingNames)){
                $errors["subHeading"] = ['code' => 'SUB_HEADING_ERROR'];
            }
            
            if (JWTAuth::country() != 'ar') { //De momento Argentina no tiene IvaDetalle

                if (!empty(json_decode($concepts['Errores'], true)['iva']) && !is_null($concepts['IvaDetalle'])) { //Si iva tiene errores, IvaDetalle siempre devuelve error
                    $errors["ivaDetail"] = ['code' => 'IVADETAIL_NOT_MATCH_ERROR'];
                } elseif (empty(json_decode($concepts['Errores'], true)['iva'])) {
                    //Iva 0 sin detalle siempre es excento
                    if (!is_null($concepts['Iva']) && $concepts['Iva'] == 0 && is_null($concepts['IvaDetalle']))
                        $concepts['IvaDetalle'] = $ivaDetail[0][0]; //Se pone por default excento de Iva

                    //Sin Iva pero con detalle
                    if (is_null($concepts['Iva']) && $concepts['IvaDetalle'])
                        $errors["ivaDetail"] = ['code' => 'IVADETAIL_NOT_MATCH_ERROR'];

                    //Valida que haya coincidencias con Detalle Iva
                    if ($concepts['IvaDetalle'] && !empty($ivaDetail[$concepts['Iva']]) && !in_array(mb_strtolower($concepts['IvaDetalle'], 'UTF-8'), $ivaDetail[$concepts['Iva']]))
                        $errors["ivaDetail"] = ['code' => 'IVADETAIL_NOT_MATCH_ERROR'];
                }

            }

            if (!empty($errors)) {
                if (empty($concepts['Errores'])) {
                    $concepts['Errores'] = json_encode($errors);
                } else {
                    $existingErrors = json_decode($concepts['Errores'], true);

                    if($existingErrors && !array_key_exists('heading', $existingErrors) && !array_key_exists('subHeading', $existingErrors)
                            && !array_key_exists('ivaDetail', $existingErrors)){
                        $mergedErrors = array_merge($existingErrors, $errors);
                        $concepts['Errores'] = json_encode($mergedErrors);
                    }else {
                        $concepts['Errores'] = json_encode($existingErrors);
                    }

                }
            }

            if (!isset($concepts['Errores']) && !$errors) $concepts['Errores'] = null;

            if($errors && !$withError) $withError = 1;
            
            $response[] = $concepts;
        }

        return array_merge(['errors' => $withError], $response);
    }


    private function continueWithoutErrors($payload) : bool {
        foreach ($payload as $concept) {
            if (!$concept['Errores']) return false;
        }
        return true;
    }
}