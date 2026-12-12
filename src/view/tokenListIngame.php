<link rel="stylesheet" href="/assets/css/tokens-inventory.css">

<section class="tokens-inventory">
    <h3 class="tokens-inventory-title">Библиотека токенов</h3>

    <div class="tokens-inventory-grid" style="grid-template-columns: repeat(<?= min(count($array_tokens), 10) ?>, 80px);">
        <?php foreach ($array_tokens as $token): ?>
            <?php
            $tokenPath = COMPAIN_DIR . '/' . $active_compain_name . '/tokens/';
            $imageName = $token['token_name'];
            $fullPath = null;
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidate = $tokenPath . $imageName . '.' . $ext;
                if (file_exists($candidate)) { $fullPath = $candidate; break; }
            }
            $srcToken = '';
            if ($fullPath !== null) {
                $imageData = base64_encode(file_get_contents($fullPath));
                $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                $mimeTypes = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
                $srcToken = 'data:' . $mimeTypes[$extension] . ';base64,' . $imageData;
            }
            $tokenName = htmlspecialchars($token['token_name'], ENT_QUOTES, 'UTF-8');
            $tokenHp = (int)$token['hp'];
            ?>
            <div class="token-inventory-cell"
                 draggable="true"
                 data-token-id="<?= (int)$token['token_id'] ?>"
                 data-token-name="<?= $tokenName ?>"
                 data-token-src="<?= $srcToken ?>">
                <?php if ($srcToken !== ''): ?>
                    <img class="token-inventory-cell__img" src="<?= $srcToken ?>" alt="<?= $tokenName ?>">
                <?php else: ?>
                    <div class="token-inventory-cell__placeholder"></div>
                <?php endif; ?>
                <div class="token-inventory-cell__hp"><?= $tokenHp ?> HP</div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<script src="/assets/js/tokens-inventory.js"></script>