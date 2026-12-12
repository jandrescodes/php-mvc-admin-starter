<?php
// Logo en sus dos variantes de color; brand.css muestra la que corresponde al tema.
// $brandVariant: 'symbol' (decorativo, junto a un texto) o 'horizontal' (lleva el nombre, alt incluido).
$brandBase ??= URL;
$brandVariant ??= 'symbol';
$brandSize ??= 33;
$brandClass ??= '';

if ($brandVariant === 'horizontal') {
    $brandFiles = ['logo-horizontal.svg', 'logo-horizontal-dark.svg'];
    $brandAlt = 'Gridge';
    $brandDims = 'height="' . (int) $brandSize . '"';
} else {
    $brandFiles = ['symbol.svg', 'symbol-dark.svg'];
    $brandAlt = '';
    $brandDims = 'width="' . (int) $brandSize . '" height="' . (int) $brandSize . '"';
}
?>
<img src="<?= $brandBase ?>img/brand/<?= $brandFiles[0] ?>" alt="<?= $brandAlt ?>" <?= $brandDims ?>
    class="brand-logo brand-logo-light <?= htmlspecialchars($brandClass) ?>">
<img src="<?= $brandBase ?>img/brand/<?= $brandFiles[1] ?>" alt="<?= $brandAlt ?>" <?= $brandDims ?>
    class="brand-logo brand-logo-dark <?= htmlspecialchars($brandClass) ?>">
<?php $brandVariant = 'symbol'; ?>
