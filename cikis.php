<?php
/**
 * Oturum Kapatma (Çıkış)
 * 5. Hafta Görevi: PHP oturumunu sonlandırma ve giriş sayfasına yönlendirme.
 */
session_start();
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

session_start();
$_SESSION['basari_mesaji'] = 'Başarıyla çıkış yaptınız.';
header('Location: giris.php');
exit;
