<?php
session_start();

/* === АВТОРИЗАЦИЯ === */
const USERNAME = 'Admin';
const PASSWORD = '1234Admin';

$lockDuration = 600; $maxAttempts = 5;
if (!isset($_SESSION['login'])) $_SESSION['login'] = ['fails'=>0,'locked_until'=>0];

function locked(){ return time() < ($_SESSION['login']['locked_until'] ?? 0); }
function fail_login($max,$dur){ $_SESSION['login']['fails']=($_SESSION['login']['fails']??0)+1; if($_SESSION['login']['fails']>=$max) $_SESSION['login']['locked_until']=time()+$dur; }
function reset_login_fails(){ $_SESSION['login']=['fails'=>0,'locked_until'=>0]; }
function redirect($q){ header("Location: ?$q"); exit; }
function authed(){ return isset($_SESSION['user']) && $_SESSION['user']===USERNAME; }

/* === ТОВАРЫ (опт в USD) === */
$products = [
  ['name'=>'6820 облигаций','usd'=>74.99],
  ['name'=>'3400 облигаций','usd'=>37.49],
  ['name'=>'1820 облигаций','usd'=>18.74],
  ['name'=>'675 облигаций', 'usd'=>7.49],
  ['name'=>'335 облигаций', 'usd'=>3.74],
  ['name'=>'66 облигаций',  'usd'=>0.74],
  ['name'=>'Сейф 2×3',      'usd'=>6.74],
  ['name'=>'Сейф 2×2',      'usd'=>2.24],
  ['name'=>'Расширенный БП','usd'=>3.74],
  ['name'=>'Премиум БП',    'usd'=>11.24],
];

/* === Параметры наценки === */
$markup = 0.334;      // +33.4% для всех валют
$rub_extra = 0.06;    // +6% ДОПОЛНИТЕЛЬНО для рубля (после добавления 33.4%)

/* === Роутинг логина === */
$page = $_GET['page'] ?? '';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && ($_POST['action'] ?? '')==='login') {
  if (locked()) redirect('page=login&error=locked');
  $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? '';
  if (hash_equals(USERNAME,$u) && hash_equals(PASSWORD,$p)) { $_SESSION['user']=USERNAME; reset_login_fails(); redirect('page=dashboard'); }
  fail_login($maxAttempts,$lockDuration); redirect('page=login&error=1');
}
if ($page==='logout') { session_destroy(); redirect('page=login'); }
if (!authed() && $page!=='login') redirect('page=login');

/* === Ввод параметров расчёта ===
   rate         — закупочная цена в грн (коэффициент)
   uah_per_usd  — курс грн за $1
   rub_per_usd  — курс руб за $1
*/
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && ($_POST['action'] ?? '')==='set_rates') {
  $norm = fn($x)=>is_numeric(str_replace(',','.',$x)) ? (float)str_replace(',','.',$x) : null;
  $rate        = $norm($_POST['rate'] ?? null);
  $uah_per_usd = $norm($_POST['uah_per_usd'] ?? null);
  $rub_per_usd = $norm($_POST['rub_per_usd'] ?? null);

  if ($rate !== null && $rate >= 0)              $_SESSION['rate'] = $rate;
  if ($uah_per_usd !== null && $uah_per_usd > 0) $_SESSION['uah_per_usd'] = $uah_per_usd;
  if ($rub_per_usd !== null && $rub_per_usd > 0) $_SESSION['rub_per_usd'] = $rub_per_usd;

  redirect('page=dashboard');
}

$rate        = $_SESSION['rate']        ?? null;  // грн
$uah_per_usd = $_SESSION['uah_per_usd'] ?? null;  // грн за $1
$rub_per_usd = $_SESSION['rub_per_usd'] ?? null;  // руб за $1

$need_uah = ($uah_per_usd === null || $uah_per_usd <= 0);
$need_rub = ($rub_per_usd === null || $rub_per_usd <= 0);
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Монитор цен — админ</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="style.css" rel="stylesheet">
  <meta http-equiv="Content-Security-Policy" content="frame-ancestors 'none';">
</head>
<body>
<?php if ($page === 'login'): ?>
  <main class="center-wrap">
    <section class="card">
      <h1>Вход в панель</h1>
      <?php if (($_GET['error'] ?? '')==='1'): ?><div class="alert">Логин или пароль неверны.</div>
      <?php elseif (($_GET['error'] ?? '')==='locked'): ?><div class="alert">Слишком много попыток. Попробуйте позже.</div><?php endif; ?>
      <form method="post" class="form" autocomplete="off">
        <input type="hidden" name="action" value="login">
        <label for="username">Логин</label>
        <input id="username" name="username" type="text" required autocomplete="off" inputmode="username">
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required autocomplete="off">
        <button type="submit">Войти</button>
      </form>
    </section>
  </main>

<?php else: ?>
  <header class="topbar">
    <div class="brand">Монитор цен</div>
    <nav><a class="logout" href="?page=logout">Выйти</a></nav>
  </header>

  <main class="dash">
    <section class="card">
      <h2>Параметры расчёта</h2>
      <form method="post" class="grid3">
        <input type="hidden" name="action" value="set_rates">
        <div>
          <label class="lbl">Закупочная цена (грн)</label>
          <input name="rate" type="number" step="0.01" min="0" placeholder="напр. 36.10" value="<?= htmlspecialchars($rate ?? '') ?>" required>
        </div>
        <div>
          <label class="lbl">Курс грн/USD</label>
          <input name="uah_per_usd" type="number" step="0.0001" min="0.0001" placeholder="напр. 41.50" value="<?= htmlspecialchars($uah_per_usd ?? '') ?>" required>
        </div>
        <div>
          <label class="lbl">Курс руб/USD</label>
          <input name="rub_per_usd" type="number" step="0.0001" min="0.0001" placeholder="напр. 80" value="<?= htmlspecialchars($rub_per_usd ?? '') ?>" required>
        </div>
        <div class="full">
          <button type="submit">Применить</button>
        </div>
      </form>

      <?php if ($need_uah || $need_rub): ?>
        <div class="alert warn">
          <?= $need_uah ? 'Укажите курс гривны к доллару. ' : '' ?>
          <?= $need_rub ? 'Укажите курс рубля к доллару.' : '' ?>
        </div>
      <?php endif; ?>

      <p class="muted">
        Формулы:<br>
        • <b>UAH (себестоимость)</b> = опт $ × закупочная цена (грн)<br>
        • <b>USD (себестоимость)</b> = UAH ÷ курс грн/USD<br>
        • <b>RUB (себестоимость)</b> = USD × курс руб/USD<br>
        • <b>Продажа UAH</b> = UAH × (1 + 33.4%)<br>
        • <b>Продажа USD</b> = USD × (1 + 33.4%)<br>
        • <b>Продажа RUB</b> = RUB × (1 + 33.4%) × (1 + 6%)
      </p>
    </section>

    <section class="card">
      <h2>Товары и расчёт</h2>
      <div class="table-wrap">
        <table class="table wide">
          <thead>
            <tr>
              <th>Товар</th>
              <th>Опт, $</th>

              <th>Итог, грн</th>
              <th>Продажа, грн</th>

              <th>Итог, $</th>
              <th>Продажа, $</th>

              <th>Итог, ₽</th>
              <th>Продажа, ₽</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($products as $p):
            $usdOpt = (float)$p['usd'];

            // Себестоимость в UAH
            $uahTotal = ($rate !== null) ? $usdOpt * $rate : null;

            // Себестоимость в USD (нужен курс грн/USD)
            $usdTotal = ($uahTotal !== null && $uah_per_usd && $uah_per_usd > 0)
                        ? ($uahTotal / $uah_per_usd) : null;

            // Себестоимость в RUB (нужен курс руб/USD)
            $rubTotal = ($usdTotal !== null && $rub_per_usd && $rub_per_usd > 0)
                        ? ($usdTotal * $rub_per_usd) : null;

            // ПРОДАЖА: +33.4% (UAH, USD)
            $uahSell = ($uahTotal!==null) ? $uahTotal * (1+$markup) : null;
            $usdSell = ($usdTotal!==null) ? $usdTotal * (1+$markup) : null;

            // ПРОДАЖА RUB: +33.4% затем +6%
            $rubSell = ($rubTotal!==null) ? $rubTotal * (1+$markup) : null;
            $rubSellFinal = ($rubSell!==null) ? $rubSell * (1+$rub_extra) : null;
          ?>
            <tr>
              <td><?= htmlspecialchars($p['name']) ?></td>
              <td><?= number_format($usdOpt, 2, '.', ' ') ?></td>

              <td><?= ($uahTotal!==null) ? number_format($uahTotal, 2, '.', ' ') : '—' ?></td>
              <td><?= ($uahSell!==null) ? number_format($uahSell, 2, '.', ' ') : '—' ?></td>

              <td><?= ($usdTotal!==null) ? number_format($usdTotal, 2, '.', ' ') : '—' ?></td>
              <td><?= ($usdSell!==null) ? number_format($usdSell, 2, '.', ' ') : '—' ?></td>

              <td><?= ($rubTotal!==null) ? number_format($rubTotal, 2, '.', ' ') : '—' ?></td>
              <td><?= ($rubSellFinal!==null) ? number_format($rubSellFinal, 2, '.', ' ') : '—' ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
<?php endif; ?>
</body>
</html>
