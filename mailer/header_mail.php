<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($mail->Subject, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body style="margin:0; padding:0; font-family:'Inter','Arial',sans-serif; background-color:#faf9f6; color:#2d2d2d;">
  <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
    <tr>
      <td align="center" style="background:#2d2d2d; padding:30px;">
        <img src="<?php echo URLBASE . SITE_LOGO; ?>" alt="<?php echo NOMBRE_TIENDA; ?>" style="max-width:200px; display:block;">
      </td>
    </tr>
    <tr>
      <td align="center" style="padding:30px;">
        <table role="presentation" cellpadding="0" cellspacing="0" width="600" style="background:#ffffff; border-radius:16px; box-shadow:0 8px 20px rgba(0,0,0,0.06); overflow:hidden;">
          <tr>
            <td style="padding:40px; text-align:left; font-size:15px; line-height:1.6;">
