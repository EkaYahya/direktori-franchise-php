<?php
declare(strict_types=1);
require_once __DIR__.'/includes/platform.php';
sfSession(); header('Cache-Control: no-store');
$error='';$values=$_POST;$brandId=(int)input($_POST?:$_GET,'brand',10);
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    verifyCsrf();$token=input($_POST,'submission_token',64);$issued=$_SESSION['lead_forms'][$token]??0;
    if(!$issued||time()-$issued<2||time()-$issued>7200||input($_POST,'website')!=='') $error='Form tidak valid. Muat ulang halaman dan coba lagi.';
    elseif(!rateLimit('lead',5,900)) {http_response_code(429);$error='Terlalu banyak permintaan. Silakan coba lagi nanti.';}
    $v=[];foreach(['name'=>150,'phone'=>50,'email'=>190,'city'=>150,'budget_range'=>100,'timeline'=>100,'message'=>3000] as $k=>$max)$v[$k]=input($_POST,$k,$max);
    $phone=preg_replace('/[^0-9]/','',$v['phone']);if(strpos($phone,'0')===0)$phone='62'.substr($phone,1);$v['phone']=$phone;
    if(!$v['name']||!$v['city']||!preg_match('/^[1-9][0-9]{8,14}$/',$phone)||($v['email']&&!filter_var($v['email'],FILTER_VALIDATE_EMAIL))||!isset(budgetOptions()[$v['budget_range']])||!isset(timelineOptions()[$v['timeline']])||input($_POST,'consent')!=='1')$error='Periksa nama, WhatsApp, kota, email, budget, timeline dan persetujuan.';
    $brand=$brandId?dbRow('SELECT id,name FROM brands WHERE id=? AND is_active=1',[$brandId]):null;
    if($brandId&&!$brand)$error='Brand tidak tersedia. Pilih brand lain.';
    if(!$error) {
        $v['brand_id']=$brandId?:null;[$score,$temp]=scoreLead($v,(int)getSetting('lead_warm_threshold','40'),(int)getSetting('lead_hot_threshold','70'));
        $uuid='SF-'.strtoupper(bin2hex(random_bytes(12)));$a=captureAttribution();
        $v=array_merge($v,$a,['lead_uuid'=>$uuid,'submission_key'=>hash('sha256',$token),'source_domain'=>parse_url(BASE_URL,PHP_URL_HOST),'lead_score'=>$score,'lead_temperature'=>$temp,'consent_at'=>date('Y-m-d H:i:s')]);
        $keys=array_keys($v);$db=getDB();
        $q=$db->prepare('INSERT INTO leads (`'.implode('`,`',$keys).'`) VALUES ('.implode(',',array_fill(0,count($keys),'?')).')');
        try{$q->execute(array_values($v));}catch(PDOException $ex){if($ex->getCode()!=='23000')throw $ex;$existing=dbRow('SELECT lead_uuid,lead_temperature FROM leads WHERE submission_key=?',[hash('sha256',$token)]);if(!$existing)throw $ex;$uuid=$existing['lead_uuid'];$temp=$existing['lead_temperature'];}
        unset($_SESSION['lead_forms'][$token]);$_SESSION['lead_success']=['event'=>'generate_lead','lead_id'=>$uuid,'brand'=>$brand['name']??'','lead_temperature'=>$temp];
        redirectTo('/minta-info/?success=1',303);
    }
}

floatingWhatsapp(false);
pageHead('Minta Info Franchise', 'Sampaikan kebutuhan dan rencana usaha Anda.', '/minta-info/', false);
breadcrumbs(['Minta Info Franchise' => '/minta-info/']);

if (isset($_GET['success'])):
    $success = $_SESSION['lead_success'] ?? null;
    unset($_SESSION['lead_success']);
    ?>
    <section class="sf-success">
        <h1><?= $success ? 'Permintaan Anda sudah diterima' : 'Terima kasih' ?></h1>
        <p><?= $success ? 'Tim akan menindaklanjuti melalui kontak yang Anda berikan.' : 'Silakan kembali ke daftar brand untuk melanjutkan pencarian.' ?></p>
        <?php if ($success): ?>
            <p>Kode referensi <strong><?= e($success['lead_id']) ?></strong></p>
            <script>dataLayer.push(<?= jsonValue($success) ?>);if(window.sfAdsLeadConversion)gtag('event','conversion',{send_to:window.sfAdsLeadConversion,transaction_id:<?= jsonValue($success['lead_id']) ?>});</script>
        <?php endif; ?>
        <a class="text-link" href="<?= e(url('/#brands')) ?>">Kembali ke daftar brand</a>
    </section>
    <?php
    pageFoot();
    exit;
endif;

$token = bin2hex(random_bytes(32));
$_SESSION['lead_forms'] = array_filter($_SESSION['lead_forms'] ?? [], function ($time) {
    return $time > time() - 7200;
});
$_SESSION['lead_forms'][$token] = time();
$_SESSION['lead_forms'] = array_slice($_SESSION['lead_forms'], -20, null, true);
$brands = getBrands();
$selectedBrand = null;
foreach ($brands as $brand) {
    if ((int) $brand['id'] === $brandId) {
        $selectedBrand = $brand;
        break;
    }
}
$contacts = [
    'name' => ['Nama lengkap', 'text', 150, 'name', 'Nama Anda'],
    'phone' => ['Nomor WhatsApp', 'tel', 50, 'tel', '08xxxxxxxxxx'],
    'email' => ['Email (opsional)', 'email', 190, 'email', 'email@contoh.com'],
    'city' => ['Kota rencana usaha', 'text', 150, 'address-level2', 'Contoh: Bandung'],
];
$waNumber = ($selectedBrand['whatsapp_number'] ?? '') ?: getSetting('whatsapp_number');
?>
<div class="lead-layout">
    <aside class="lead-aside">
        <h1>Minta info franchise</h1>
        <p class="lead-intro">Isi kebutuhan Anda di formulir ini. Tim SeputarFranchise menindaklanjuti lewat WhatsApp atau email yang Anda isi.</p>
        <?php if ($selectedBrand): ?>
            <div class="lead-brand">
                <span class="lead-brand-logo"><?php brandImage($selectedBrand); ?></span>
                <span class="lead-brand-text">
                    <small>Brand yang Anda pilih</small>
                    <strong><?= e($selectedBrand['name']) ?></strong>
                    <?php if ($selectedBrand['investment_min'] !== null || $selectedBrand['investment_max'] !== null): ?>
                        <span>Kisaran modal <?= e(moneyShort($selectedBrand['investment_min'], $selectedBrand['investment_max'])) ?></span>
                    <?php endif; ?>
                </span>
                <a class="text-link" href="<?= e(brandUrl($selectedBrand)) ?>">Lihat profil</a>
            </div>
        <?php endif; ?>
        <div class="lead-next">
        <h2>Setelah formulir dikirim</h2>
        <ol class="lead-steps">
            <li>Data dan rencana usaha Anda kami terima, lengkap dengan kode referensi.</li>
            <li>Tim kami menghubungi Anda lewat WhatsApp atau email untuk memperjelas kebutuhan.</li>
            <li>Anda mendapat informasi kemitraan brand yang dipilih, atau pilihan brand yang sesuai modal bila belum menentukan.</li>
        </ol>
        <?php if ($waNumber): ?>
            <div class="lead-wa">
                <p>Lebih suka chat langsung?</p>
                <a class="btn-outline" data-whatsapp data-brand="<?= e($selectedBrand['name'] ?? '') ?>" href="<?= e(url('whatsapp/' . ($selectedBrand ? '?brand=' . $selectedBrand['id'] : ''))) ?>" target="_blank" rel="nofollow noopener">Chat lewat WhatsApp</a>
            </div>
        <?php endif; ?>
        </div>
    </aside>

    <form method="post" action="<?= e(url('minta-info/')) ?>" class="lead-form" data-lead-form>
        <?php if ($error): ?><p role="alert" class="sf-error"><?= e($error) ?></p><?php endif; ?>
        <?= csrfField() ?>
        <input type="hidden" name="submission_token" value="<?= e($token) ?>">
        <label class="sf-honey" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>

        <fieldset class="lead-group">
            <legend><span>1</span>Data kontak</legend>
            <div class="lead-grid">
                <?php foreach ($contacts as $key => [$label, $type, $max, $autocomplete, $placeholder]): ?>
                    <label class="field"><?= e($label) ?>
                        <input name="<?= e($key) ?>" type="<?= e($type) ?>" maxlength="<?= $max ?>" autocomplete="<?= e($autocomplete) ?>" placeholder="<?= e($placeholder) ?>" value="<?= e(input($values, $key, $max)) ?>"<?= $key === 'phone' ? ' inputmode="tel"' : '' ?><?= $key !== 'email' ? ' required' : '' ?>>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset class="lead-group">
            <legend><span>2</span>Rencana usaha</legend>
            <label class="field">Brand yang diminati
                <select name="brand">
                    <option value="">Belum menentukan</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= e($brand['id']) ?>" <?= (int) $brand['id'] === $brandId ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php foreach (['budget_range' => ['Kisaran modal yang disiapkan', budgetOptions()], 'timeline' => ['Kapan ingin mulai usaha', timelineOptions()]] as $key => [$label, $options]): ?>
                <div class="choice-group" role="radiogroup" aria-labelledby="label-<?= e($key) ?>">
                    <p class="choice-label" id="label-<?= e($key) ?>"><?= e($label) ?></p>
                    <div class="choice-options">
                        <?php $first = true; foreach ($options as $value => $caption): ?>
                            <label class="choice">
                                <input type="radio" name="<?= e($key) ?>" value="<?= e($value) ?>"<?= input($values, $key) === $value ? ' checked' : '' ?><?= $first ? ' required' : '' ?>>
                                <span><?= e($caption) ?></span>
                            </label>
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <label class="field">Pesan (opsional)
                <textarea name="message" rows="3" maxlength="3000" placeholder="Contoh: sudah punya ruko 4x8 meter di dekat kampus"><?= e(input($values, 'message', 3000)) ?></textarea>
            </label>
        </fieldset>

        <label class="consent-field">
            <input type="checkbox" name="consent" value="1" required <?= input($values, 'consent') === '1' ? 'checked' : '' ?>>
            <span>Saya setuju data digunakan untuk menindaklanjuti permintaan ini sesuai <a href="<?= e(url('kebijakan-privasi/')) ?>">Kebijakan Privasi</a>.</span>
        </label>
        <button class="btn-primary lead-submit" type="submit">Kirim permintaan info</button>
    </form>
</div>
<?php pageFoot(); ?>
