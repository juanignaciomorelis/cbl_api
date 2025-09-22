# Endpoints de ClickHouse

Este documento describe los endpoints disponibles para interactuar con ClickHouse.

## Configuración

Agrega las siguientes variables a tu archivo `.env`:

```env
# Configuración de ClickHouse
CLICKHOUSE_HOST=localhost
CLICKHOUSE_PORT=8123
CLICKHOUSE_USERNAME=default
CLICKHOUSE_PASSWORD=
CLICKHOUSE_DATABASE=default
CLICKHOUSE_TIMEOUT_CONNECT=5
CLICKHOUSE_TIMEOUT_QUERY=30
CLICKHOUSE_HTTPS=false
CLICKHOUSE_RETRIES=0
```

## Endpoints Disponibles

### 1. Test de Conexión
**GET** `/api/clickhouse/ping`

Verifica si la conexión a ClickHouse está funcionando correctamente.

**Respuesta exitosa:**
```json
{
    "success": true,
    "message": "Conexión a ClickHouse exitosa",
    "server_info": {
        "version": "23.8.1.94",
        "uptime_seconds": 86400
    }
}
```

### 2. Consulta de Ejemplo
**GET** `/api/clickhouse/example`

Ejecuta una consulta de ejemplo que muestra información de las tablas del sistema.

**Respuesta exitosa:**
```json
{
    "success": true,
    "data": [
        {
            "name": "mi_tabla",
            "engine": "MergeTree",
            "total_rows": "1000",
            "total_bytes": "50000"
        }
    ],
    "query_info": {
        "query": "SELECT name, engine, total_rows, total_bytes FROM system.tables WHERE database != 'system' LIMIT 10",
        "rows_count": 1,
        "execution_time": "0.002"
    }
}
```

### 3. Consulta Personalizada
**POST** `/api/clickhouse/query`

Ejecuta una consulta SQL personalizada. Por seguridad, solo se permiten consultas SELECT.

**Parámetros:**
- `query` (string, requerido): La consulta SQL a ejecutar

**Ejemplo de request:**
```json
{
    "query": "SELECT count() FROM system.numbers LIMIT 1"
}
```

**Respuesta exitosa:**
```json
{
    "success": true,
    "data": [
        {
            "count()": "1"
        }
    ],
    "query_info": {
        "query": "SELECT count() FROM system.numbers LIMIT 1",
        "rows_count": 1,
        "execution_time": "0.001"
    }
}
```

### 4. Listar Bases de Datos
**GET** `/api/clickhouse/databases`

Obtiene la lista de bases de datos disponibles.

**Respuesta exitosa:**
```json
{
    "success": true,
    "databases": [
        "default",
        "system",
        "mi_base_datos"
    ]
}
```

### 5. Listar Tablas
**GET** `/api/clickhouse/tables?database=nombre_bd`

Obtiene información de las tablas de una base de datos específica.

**Parámetros de query:**
- `database` (string, opcional): Nombre de la base de datos. Por defecto: "default"

**Respuesta exitosa:**
```json
{
    "success": true,
    "database": "default",
    "tables": [
        {
            "name": "eventos",
            "engine": "MergeTree",
            "total_rows": "1000000",
            "total_bytes": "50000000"
        },
        {
            "name": "usuarios",
            "engine": "ReplacingMergeTree",
            "total_rows": "50000",
            "total_bytes": "2000000"
        }
    ]
}
```

## Manejo de Errores

Todos los endpoints devuelven errores en el siguiente formato:

```json
{
    "error": "Tipo de error",
    "message": "Descripción detallada del error"
}
```

### Códigos de Error Comunes

- **400**: Parámetros inválidos o consulta no permitida
- **500**: Error de conexión o error interno del servidor ClickHouse

## Autenticación

Todos los endpoints requieren autenticación. Incluye el token JWT en el header:

```
Authorization: Bearer tu_token_jwt
```

## Ejemplos de Uso

### Con cURL

```bash
# Test de conexión
curl -H "Authorization: Bearer tu_token" \
     http://tu-servidor/api/clickhouse/ping

# Consulta personalizada
curl -X POST \
     -H "Authorization: Bearer tu_token" \
     -H "Content-Type: application/json" \
     -d '{"query": "SELECT version()"}' \
     http://tu-servidor/api/clickhouse/query
```

### Con JavaScript (Axios)

```javascript
// Configurar axios con el token
const api = axios.create({
    baseURL: 'http://tu-servidor/api',
    headers: {
        'Authorization': `Bearer ${token}`
    }
});

// Test de conexión
const ping = await api.get('/clickhouse/ping');

// Consulta personalizada
const result = await api.post('/clickhouse/query', {
    query: 'SELECT count() FROM mi_tabla'
});
```
