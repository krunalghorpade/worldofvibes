<?php
// Keep each application tied to its form and redirect after a successful send.
session_name('wov_careers');
session_set_cookie_params([
    'path' => '/careers/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('Cache-Control: no-store');

function html($value) {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (empty($_SESSION['application_token'])) {
    $_SESSION['application_token'] = bin2hex(random_bytes(32));
}
$data = array_fill_keys(['name', 'email', 'role', 'portfolio', 'note'], '');
$error = '';
$sent = !empty($_SESSION['application_sent']);
unset($_SESSION['application_sent']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = false;
    foreach ($data as $field => $_) {
        $data[$field] = isset($_POST[$field]) && is_string($_POST[$field]) ? trim($_POST[$field]) : '';
    }
    $token = $_POST['token'] ?? '';
    $portfolio = $data['portfolio'];
    $validPortfolio = $portfolio === '' || (
        strlen($portfolio) <= 1500 && filter_var($portfolio, FILTER_VALIDATE_URL) &&
        in_array(strtolower(parse_url($portfolio, PHP_URL_SCHEME)), ['https', 'http'], true)
    );
    if (!is_string($token) || !hash_equals($_SESSION['application_token'], $token) || !empty($_POST['company_site'])) {
        http_response_code(400);
        $error = 'Your form has expired. Review your details and send the application again.';
    } elseif (!preg_match('/\A[^\r\n]{1,100}\z/u', $data['name']) ||
              !preg_match('/\A[^\r\n]{1,120}\z/u', $data['role']) ||
              strlen($data['email']) > 254 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL) ||
              !preg_match('/\A.{1,4000}\z/us', $data['note']) || !$validPortfolio) {
        http_response_code(422);
        $error = 'Check your name, email, role and introduction. If you include a portfolio or résumé, use a full web address.';
    } else {
        $recipient = 'rock@worldofvibes.com';
        $message = "Name: " . $data['name'] . "\nEmail: " . $data['email'] .
            "\nRole: " . $data['role'] . "\nRésumé or portfolio: " . ($portfolio ?: 'Not supplied') .
            "\n\nIntroduction\n" . $data['note'];
        $headers = [
            'From' => 'World of Vibes Careers <rock@worldofvibes.com>',
            'Reply-To' => $data['email'],
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ];
        $queued = function_exists('mail') && mail($recipient, 'World of Vibes careers application',
            chunk_split(base64_encode($message)), $headers);
        if ($queued) {
            $_SESSION['application_token'] = bin2hex(random_bytes(32));
            $_SESSION['application_sent'] = true;
            header('Location: /careers/#application', true, 303);
            exit;
        }
        http_response_code(503);
        $error = 'We couldn’t send your application. Try again or email your details to rock@worldofvibes.com.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#000000">
  <title>Careers — World of Vibes</title>
  <meta name="description" content="Apply to work with World of Vibes in artist management, events, music and production.">
  <link rel="icon" href="/assets/favicon.png" type="image/png">
  <link rel="stylesheet" href="/styles.css?v=572b538760">
  <script defer src="/assets/reveal.js?v=24f432345e"></script>
</head>
<body class="inner-page careers-page">
  <a class="skip" href="#main">Skip to main content</a>
  <header class="page-header">
    <a href="/" aria-label="World of Vibes home"><img src="/assets/world-of-vibes.svg" width="1282" height="162" alt="World of Vibes"></a>
    <nav aria-label="Main"><a href="/projects/">PROJECTS</a><a href="/artists/">ARTISTS</a><a href="/articles/">ARTICLES</a><a href="/about/">ABOUT US</a><a href="/careers/" aria-current="page">CAREERS</a><a href="/contact/">CONTACT</a></nav>
  </header>
  <main id="main" tabindex="-1">
    <header class="listing-mast"><h1>Careers</h1><p>Work with the team behind the artists,<br>the releases and the shows.</p></header>
    <div class="careers-layout">
      <aside class="careers-intro">
        <h2>Open applications</h2>
        <p>Tell us which role interests you and what you would bring to it. We welcome introductions across artist management, booking, event production and music.</p>
        <img src="/assets/mvp-dj-booth.webp" width="850" height="567" alt="The production booth at MVP Music Festival">
      </aside>
      <section class="application" id="application" aria-labelledby="apply-title">
        <h2 id="apply-title">Apply for a role</h2>
        <?php if ($sent): ?>
          <p class="form-status" role="status">Thank you. Your application has been submitted to the World of Vibes team.</p>
        <?php else: ?>
          <?php if ($error !== ''): ?><p class="form-status" role="alert"><?= html($error) ?></p><?php endif; ?>
          <form method="post" action="/careers/#application">
            <input type="hidden" name="token" value="<?= html($_SESSION['application_token']) ?>">
            <div class="form-trap" aria-hidden="true"><label>Leave this field empty<input name="company_site" tabindex="-1" autocomplete="off"></label></div>
            <label>Your name<input type="text" name="name" autocomplete="name" required maxlength="100" value="<?= html($data['name']) ?>"></label>
            <label>Email address<input type="email" name="email" autocomplete="email" required maxlength="254" value="<?= html($data['email']) ?>"></label>
            <label class="form-wide">Role you’re interested in<input type="text" name="role" required maxlength="120" list="roles" value="<?= html($data['role']) ?>"></label>
            <datalist id="roles"><option value="Artist management"><option value="Talent booking"><option value="Event production"><option value="Music production"></datalist>
            <label class="form-wide">Résumé or portfolio link (optional)<input type="url" name="portfolio" maxlength="1500" placeholder="https://" value="<?= html($data['portfolio']) ?>"></label>
            <label class="form-wide">Introduce yourself<textarea name="note" required maxlength="4000" rows="5"><?= html($data['note']) ?></textarea></label>
            <p class="form-help">Your application goes to Rock Kacchi at World of Vibes.</p>
            <button type="submit" class="apply-button">Send application <span aria-hidden="true">↗</span></button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </main>
  <footer class="site-footer">
    <div class="footer-grid">
      <section class="footer-booking" id="connect" aria-labelledby="connect-title">
        <h2 id="connect-title">Let’s connect</h2>
        <address>
          <span>Rock Kacchi <small>Founder, World of Vibes</small></span>
          <a href="tel:+919834179271">+91 98341 79271</a>
          <a href="mailto:rock@worldofvibes.com">rock@worldofvibes.com</a>
        </address>
        <a class="email-rock" href="mailto:rock@worldofvibes.com?subject=World%20of%20Vibes%20enquiry">Email Rock <span aria-hidden="true">↗</span></a>
      </section>
      <nav aria-label="Footer"><h2>Explore</h2>
        <a href="/projects/">Projects</a><a href="/artists/">Artists</a><a href="/articles/">Articles</a>
        <a href="/services/">Services</a><a href="/about/">About us</a><a href="/awards/">Awards</a><a href="/careers/">Careers</a><a href="/contact/">Contact</a>
      </nav>
      <div><h2>Follow</h2>
        <a href="https://www.instagram.com/worldofvibess/">Instagram ↗</a>
        <a href="https://www.youtube.com/@worldofvibess">YouTube ↗</a>
      </div>
    </div>
    <a class="footer-wordmark" href="/" aria-label="World of Vibes home"><img src="/assets/world-of-vibes.svg" width="1282" height="162" loading="lazy" alt="World of Vibes"></a>
  </footer>
</body>
</html>
