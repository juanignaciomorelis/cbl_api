<!DOCTYPE html>
<html>
<head>
    <title>Barcode PDF</title>
</head>
<body>
    <table cellpadding="0" cellspacing="0" border="0" align="center" style="background:#fff;line-height:100%!important;margin:0;padding:0;width:100%!important" bgcolor="#fff">
        <tbody>
            <tr>
                <td>
                    <table style="margin: auto; max-width: 635px; min-width: 320px; width: 100%">
                        <tbody>
                            <tr>
                                <td valign="top">
                                    <table cellpadding="0" cellspacing="0" border="0" style="color: #c0c0c0;  line-height: 26px; margin: 0 auto 26px; width: 100%">
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td valign="top" style="padding: 0 20px">
                                    <table cellpadding="0" cellspacing="0" border="0" align="center" style="background-clip: padding-box; border-radius: 3px; line-height: 20px; margin: 0 auto; width: 100%">
                                        <tbody>
                                            <tr>
                                                <td valign="top">
                                                    <table cellpadding="0" cellspacing="0" border="0" style="border: none; border-collapse: separate; font-size: 1px; height: 2px; line-height: 3px; width: 100%">
                                                        <tbody>
                                                            <tr>
                                                                <td valign="top" style="background: #CCC;; border: none;  width: 100%" bgcolor="#95d0c3">&nbsp;</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                    <table cellpadding="0" cellspacing="0" border="0" style="background-clip: padding-box; border: none; width: 100%">
                                                        <tbody>
                                                            <tr>
                                                                <td>
                                                                    <div style="border: solid thin #ddd; padding: 20px; background-color: #fff;border-bottom: none;text-align: center;">
                                                                        <img src="https://app.contabilium.com/files/usuarios/{{ $userId }}.png" alt='Logo' style="max-width:250px" />
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td style="background: white; background-clip: padding-box; border: solid thin #ddd; color: #525252;  line-height: 22px; overflow: hidden; padding: 20px 40px 30px" bgcolor="white">
                                                                    <div style="margin-bottom: 16px; margin-top: 0; padding-top: 0; text-align: left!important" align="left">
                                                                        <h1 style="font-size:24px;margin-top:10px;margin-bottom: 0px;font-family:'Poppins','Arial',Helvetica,sans-serif; ">
                                                                            Hola {{ $name }},
                                                                        </h1>
                                                                    </div>
                                                                    <br>
                                                                    <div align="left" style="color:#111111;font-family:'Poppins','Arial',Helvetica,sans-serif, sans-serif;display: contents;">
                                                                        <p style="font-size:16px; ">
                                                                        <NOTIFICACION> {{ $message }}
                                                                        </p>
                                                                        <br>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td height="70" valign="middle" style="padding-bottom:20px;">
                                                                    <div>
                                                                        <div align='center'>
                                                                            <br>
                                                                            <span style="font-size:13px;color:#888;font-family:'Poppins','Arial',Helvetica,sans-serif, sans-serif;line-height:200%;">Envío automático generado por Contabilium.com. No respondas este mail.</span>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td valign="top" height="20"></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
    </table>
</body>
</html>