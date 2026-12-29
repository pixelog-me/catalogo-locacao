<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title><?php echo esc_html( $title ); ?></title>
</head>
<body style="margin:0;padding:0;background:#f5f2f3;-webkit-text-size-adjust:100%">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f5f2f3"><?php echo esc_html( $preheader ); ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f5f2f3">
<tr><td align="center" style="padding:32px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;font-family:Arial,Helvetica,sans-serif;color:#2b2126">
<tr><td style="padding:30px 32px;background:#66314a;border-radius:14px 14px 0 0;text-align:center">
<a href="<?php echo esc_url( $store['site'] ); ?>" style="text-decoration:none"><img src="<?php echo esc_url( CLV_URL . 'assets/images/lubarbe-logo-email.png' ); ?>" width="167" height="38" alt="LuBarbe Noivas" style="display:inline-block;width:167px;height:38px;border:0;color:#ffffff;font:400 22px/38px Georgia,'Times New Roman',serif;letter-spacing:4px"></a>
</td></tr>
<tr><td style="padding:36px 32px 32px;background:#ffffff">
<?php if ( ! empty( $badge ) ) : ?><div style="margin:0 0 14px"><span style="display:inline-block;padding:5px 12px;border-radius:99px;background:<?php echo esc_attr( $badge[1] ); ?>;color:<?php echo esc_attr( $badge[2] ); ?>;font:700 12px/1.2 Arial,Helvetica,sans-serif;letter-spacing:.5px"><?php echo esc_html( $badge[0] ); ?></span></div><?php endif; ?>
<h1 style="margin:0 0 12px;color:#2b2126;font:400 26px/1.3 Georgia,'Times New Roman',serif"><?php echo esc_html( $title ); ?></h1>
<?php echo $content; ?>
</td></tr>
<tr><td style="padding:24px 32px 28px;background:#faf7f8;border-top:1px solid #eee5e9;border-radius:0 0 14px 14px;text-align:center;color:#85777e;font:13px/1.6 Arial,Helvetica,sans-serif">
<strong style="color:#66314a"><?php echo esc_html( $store['name'] ); ?></strong><br>
<?php if ( $store['address'] ) : ?><?php echo esc_html( $store['address'] ); ?><br><?php endif; ?>
<a href="<?php echo esc_url( $store['site'] ); ?>" style="color:#66314a;text-decoration:underline"><?php echo esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $store['site'] ) ) ); ?></a><?php if ( $store['whatsapp'] ) : ?> · <a href="<?php echo esc_url( $store['whatsapp'] ); ?>" style="color:#66314a;text-decoration:underline">WhatsApp</a><?php endif; ?>
<?php if ( ! empty( $footnote ) ) : ?><div style="margin-top:14px;color:#a3969c;font-size:12px"><?php echo esc_html( $footnote ); ?></div><?php endif; ?>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
