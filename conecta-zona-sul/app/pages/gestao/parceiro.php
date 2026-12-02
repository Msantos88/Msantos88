<?php
$g = require_gestao();
$id = input_int('id');
$p = one('SELECT * FROM parceiros WHERE id = ?', [$id]);
if (!$p) {
    not_found();
}
if (is_post()) {
    check_csrf();
    $bairro = (string)input('bairro');
    $lat = is_numeric(input('lat')) ? (float)input('lat') : null;
    $lng = is_numeric(input('lng')) ? (float)input('lng') : null;
    if ($bairro !== $p['bairro'] && input('lat') === (string)$p['lat']) {
        [$lat, $lng] = coord_bairro($bairro);
    }
    $dados = [
        'nome' => mb_substr((string)input('nome'), 0, 120) ?: $p['nome'],
        'categoria_id' => input_int('categoria_id') ?: $p['categoria_id'],
        'bairro' => $bairro,
        'lat' => $lat, 'lng' => $lng,
        'plano' => input('plano') === 'exclusivo' ? 'exclusivo' : 'padrao',
        'pago_ate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)input('pago_ate')) ? (string)input('pago_ate') : $p['pago_ate'],
        'whatsapp' => mb_substr((string)input('whatsapp'), 0, 30),
        'instagram' => mb_substr((string)input('instagram'), 0, 60),
        'descricao' => mb_substr((string)input('descricao'), 0, 255),
        'endereco' => mb_substr((string)input('endereco'), 0, 200),
    ];
    update('parceiros', $dados, 'id = ?', [$id]);
    $novo = one('SELECT * FROM parceiros WHERE id = ?', [$id]);
    $conf = conflitos_exclusividade($novo);
    flash('Empresa atualizada.' . ($conf ? ' Atenção: conflito de exclusividade com ' . $conf[0]['nome'] . ' a ' . km($conf[0]['km']) . ' km.' : ''), $conf ? 'warn' : 'ok');
    redirect('gestao/parceiro', ['id' => $id]);
}
$pagamentos = all('SELECT * FROM pagamentos WHERE parceiro_id = ? ORDER BY pago_em DESC LIMIT 12', [$id]);
$head = '<link rel="stylesheet" href="' . e(asset('js/vendor/leaflet/leaflet.css')) . '">';
page_start(['title' => $p['nome'], 'area' => 'gestao', 'tab' => 'gestao/pessoas', 'back' => 'gestao/pessoas?f=parceiros', 'head' => $head]);
?>
<h1 class="h1"><?= e($p['nome']) ?></h1>
<?= form_open('gestao/parceiro?id=' . $id, 'class="card form"') ?>
  <?= field('nome', 'Nome da empresa', ['value' => $p['nome'], 'required' => true]) ?>
  <div class="fields2">
    <?= field('categoria_id', 'Categoria', ['type' => 'select', 'options' => opcoes_categorias(), 'value' => (string)$p['categoria_id']]) ?>
    <?= field('bairro', 'Bairro', ['type' => 'select', 'options' => opcoes_bairros(), 'value' => $p['bairro']]) ?>
    <?= field('plano', 'Plano', ['type' => 'select', 'options' => ['padrao' => 'Padrão · ' . brl(valor_plano('padrao')), 'exclusivo' => 'Exclusivo · ' . brl(valor_plano('exclusivo'))], 'value' => $p['plano']]) ?>
    <?= field('pago_ate', 'Mensalidade paga até', ['type' => 'date', 'value' => (string)$p['pago_ate']]) ?>
    <?= field('whatsapp', 'WhatsApp', ['value' => $p['whatsapp']]) ?>
    <?= field('instagram', 'Instagram', ['value' => $p['instagram']]) ?>
  </div>
  <?= field('descricao', 'Descrição', ['value' => $p['descricao']]) ?>
  <?= field('endereco', 'Endereço', ['value' => $p['endereco']]) ?>
  <p class="legend">Localização no mapa (toque para ajustar o ponto)</p>
  <div id="map" class="map small"></div>
  <input type="hidden" name="lat" id="lat" value="<?= e((string)$p['lat']) ?>"><input type="hidden" name="lng" id="lng" value="<?= e((string)$p['lng']) ?>">
  <button class="btn" type="submit">Salvar</button>
</form>
<section class="card stack">
  <h2 class="h2">Pagamentos</h2>
  <div class="rows">
    <?php foreach ($pagamentos as $x): ?><div class="rowline"><span><?= e(fmt_date($x['pago_em'])) ?> · <?= e(ucfirst($x['forma'])) ?></span><b><?= e(brl($x['valor'])) ?></b></div><?php endforeach; ?>
    <?php if (!$pagamentos): ?><?= empty_state('Nenhum pagamento registrado.') ?><?php endif; ?>
  </div>
</section>
<?php
$ll = json_encode([$p['lat'] !== null ? (float)$p['lat'] : -23.66, $p['lng'] !== null ? (float)$p['lng'] : -46.69]);
page_end('<script src="' . e(asset('js/vendor/leaflet/leaflet.js')) . '"></script><script>(function(){var ll=' . $ll . ';var m=L.map("map").setView(ll,14);
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:18,attribution:"&copy; OpenStreetMap"}).addTo(m);
var mk=L.circleMarker(ll,{radius:9,color:"#fff",weight:2,fillColor:"#173B7B",fillOpacity:1}).addTo(m);
m.on("click",function(e){mk.setLatLng(e.latlng);document.getElementById("lat").value=e.latlng.lat.toFixed(6);document.getElementById("lng").value=e.latlng.lng.toFixed(6);});})();</script>');
