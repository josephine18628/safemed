<?php
require_once __DIR__ . '/../../controllers/ProductController.php';
$sidebarController = new ProductController();
$categories = $sidebarController->getEveryCategory();
$brands = $sidebarController->getEveryBrand();
?>
<aside id="sidebar">
    <button id="sidebar-close" class="sidebar-close-btn" aria-label="Close menu">✕</button>
    <h3>Type</h3>
    <ul>
        <li><a href="<?= ROOT_PREFIX ?>index.php?type=vitamin">Multivitamins &amp; supplements</a></li>
        <li><a href="<?= ROOT_PREFIX ?>index.php?type=otc">Over the counter (OTC)</a></li>
        <li><a href="<?= ROOT_PREFIX ?>index.php?type=prescription">Prescription only</a></li>
    </ul>

    <h3>Categories</h3>
    <ul>
        <?php if (empty($categories)): ?>
            <li>No categories yet</li>
        <?php else: ?>
            <?php foreach ($categories as $category): ?>
                <li><a href="<?= ROOT_PREFIX ?>index.php?cat=<?= (int)$category['cat_id'] ?>"><?= e($category['cat_name']) ?></a></li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>

    <h3>Brands</h3>
    <ul>
        <?php if (empty($brands)): ?>
            <li>No brands yet</li>
        <?php else: ?>
            <?php foreach ($brands as $brand): ?>
                <li><a href="<?= ROOT_PREFIX ?>index.php?brand=<?= (int)$brand['brand_id'] ?>"><?= e($brand['brand_name']) ?></a></li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>
</aside>
