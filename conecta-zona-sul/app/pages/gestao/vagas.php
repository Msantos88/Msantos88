<?php
$g = require_gestao();
if (is_post()) {
    check_csrf();
    $r = input_int('raio');
    if (in_array($r, [3, 5, 10], true)) {
        set_setting('raio_km', (string)$r);
        flash('Raio de exclusividade agora é de ' . $r . ' km.');
    }
    redirect('gestao/vagas', ['cat' => input('cat')]);
}
$cats = all("SELECT c.*, 
    (SELECT COUNT(*) FROM parceiros p WHERE p.categoria_id = c.id AND p.ativo = 1) AS ativos,
    (SELECT COUNT(*) FROM parceiros p WHERE p.categoria_id = c.id AND p.ativo = 1 AND p.plano = 'exclusivo') AS exclusivos,
    (SELECT COUNT(*) FROM parceiros p JOIN usuarios u ON u.id = p.usuario_id WHERE p.categoria_id = c.id AND p.ativo = 0 AND u.status = 'pendente') AS fila
    FROM categorias c ORDER BY c.tipo, c.nome");
$catId = input_int('cat');
if (!$catId) {
    foreach ($cats as $c) { if ($c['ativos'] || $c['fila']) { $catId = (int)$c['id']; break; } }
    $catId = $catId ?: (int)($cats[0]['id'] ?? 0);
}
$catNome = '';
foreach ($cats as $c) if ((int)$c['id'] === $catId) $catNome = $c['nome'];
$pontos = [];
foreach (all("SELECT p.*, u.status FROM parceiros p LEFT JOIN usuarios u ON u.id = p.usuario_id WHERE p.categoria_id = ? AND (p.ativo = 1 OR u.status = 'pendente')", [$catId]) as $p) {
    if ($p['lat'] === null) continue;
    $pontos[] = ['nome' => $p['nome'], 'bairro' => $p['bairro'], 'lat' => (float)$p['lat'], 'lng' => (float)$p['lng'],
        'ex' => (int)$p['ativo'] === 1 && $p['plano'] === 'exclusivo', 'fila' => (int)$p['ativo'] === 0, 'id' => (int)$p['id']];
}
$raio = raio_km();
$opts = [];
foreach ($cats as $c) $opts[$c['tipo'] === 'servico' ? 'Serviços sob demanda' : 'Produtos e comércio'][$c['id']] = $c['nome'] . ' (' . $c['ativos'] . ')';
$head = '<link rel="stylesheet" href="' . e(asset('js/vendor/leaflet/leaflet.css')) . '">';
page_start(['title' => 'Vagas por região', 'area' => 'gestao', 'tab' => 'gestao/vagas', 'wide' => true, 'head' => $head]);
?>
<h1 class="h1">Vagas por região</h1>
<p class="muted">A exclusividade vale por região. A mesma categoria pode ter mais de um parceiro, desde que nenhum dos dois esteja no plano Exclusivo dentro do raio.</p>
<div class="grid2">
  <?= form_open('gestao/vagas', 'class="card form"') ?>
    <input type="hidden" name="cat" value="<?= $catId ?>">
    <p class="legend">Raio de exclusividade</p>
    <div class="btns">
      <?php foreach ([3, 5, 10] as $r): ?><button class="btn sm <?= (int)$raio === $r ? '' : 'ghost' ?>" name="raio" value="<?= $r ?>"><?= $r ?> km</button><?php endforeach; ?>
    </div>
    <p class="muted small">Vale para todas as categorias. Mudar o raio não remove ninguém, só muda as próximas aprovações.</p>
  </form>
  <form method="get" action="<?= e(url('gestao/vagas')) ?>" class="card form">
    <?= field('cat', 'Categoria no mapa', ['type' => 'select', 'options' => $opts, 'value' => (string)$catId, 'attrs' => 'onchange="this.form.submit()"']) ?>
    <div class="legend-row"><span><i style="background:#173B7B"></i>Parceiro Padrão</span><span><i style="background:#E7B724"></i>Exclusivo (círculo = zona)</span><span><i style="background:#fff;border:2px solid #B02F24"></i>Na fila de adesão</span></div>
  </form>
</div>
<div id="map" class="map" role="img" aria-label="Mapa de <?= e($catNome) ?>"></div>
<p class="muted small">Posições aproximadas pelo centro do bairro. Ajuste o ponto exato de cada parceiro em Pessoas &gt; Editar empresa.</p>
<section class="card">
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Categoria</th><th class="num">Parceiros</th><th class="num">Exclusivos</th><th class="num">Na fila</th></tr></thead>
    <tbody>
    <?php foreach ($cats as $c): ?>
      <tr><td><a href="<?= e(url('gestao/vagas', ['cat' => $c['id']])) ?>"><?= e($c['nome']) ?></a><?= $c['tipo'] === 'servico' ? ' <span class="muted small">serviço</span>' : '' ?></td>
        <td class="num"><?= (int)$c['ativos'] ?: '<span class="chip ok">Vaga livre</span>' ?></td><td class="num"><?= (int)$c['exclusivos'] ?></td><td class="num"><?= (int)$c['fila'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php
$js = '<script src="' . e(asset('js/vendor/leaflet/leaflet.js')) . '"></script><script>
(function(){var P=' . json_encode($pontos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ',R=' . json_encode($raio) . ';
var m=L.map("map",{scrollWheelZoom:false}).setView([-23.66,-46.69],12);
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",{maxZoom:18,attribution:"&copy; OpenStreetMap"}).addTo(m);
var b=[];P.forEach(function(p){var ll=[p.lat,p.lng];b.push(ll);
 if(p.ex)L.circle(ll,{radius:R*1000,color:"#E7B724",weight:2,fillColor:"#E7B724",fillOpacity:.12}).addTo(m);
 var mk=L.circleMarker(ll,{radius:8,color:p.fila?"#B02F24":"#fff",weight:2,fillColor:p.fila?"#fff":(p.ex?"#E7B724":"#173B7B"),fillOpacity:1}).addTo(m);
 var d=document.createElement("div");d.textContent=p.nome+" · "+p.bairro+(p.ex?" · Exclusivo":"")+(p.fila?" · na fila":"");mk.bindPopup(d);});
if(b.length)m.fitBounds(b,{padding:[40,40],maxZoom:13});})();</script>';
page_end($js);
