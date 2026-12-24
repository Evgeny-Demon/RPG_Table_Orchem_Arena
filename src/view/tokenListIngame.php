<link rel="stylesheet" href="/assets/css/tokens-inventory.css">

<section class="tokens-inventory">
    <h3 class="tokens-inventory-title">Библиотека токенов</h3>

    <?php $cols = max(1, min(count($array_tokens), 8)); ?>
    <div class="tokens-inventory-grid"
         style="grid-template-columns: repeat(<?= $cols ?>, 110px);">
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
            $tokenComment = htmlspecialchars((string)$token['master_comment'], ENT_QUOTES, 'UTF-8');
            $tokenTitle = htmlspecialchars((string)($token['token_name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $isVisible = !empty($token['visibility']);
            ?>
            <div class="token-inventory-cell"
                 draggable="true"
                 data-token-id="<?= (int)$token['token_id'] ?>"
                 data-token-name="<?= $tokenName ?>"
                 data-token-comment="<?= $tokenComment ?>"
                 data-token-src="<?= $srcToken ?>"
                 data-token-visibility="<?= !empty($token['visibility']) ? '1' : '0' ?>">
                <button type="button"
                        class="token-inventory-cell__toggle <?= $isVisible ? 'is-on' : 'is-off' ?>"
                        title="<?= $isVisible ? 'Включено' : 'Выключено' ?>"></button>

                <?php if ($srcToken !== ''): ?>
                    <img class="token-inventory-cell__img" src="<?= $srcToken ?>" alt="<?= $tokenName ?>">
                <?php else: ?>
                    <div class="token-inventory-cell__placeholder"></div>
                <?php endif; ?>

                <div class="token-inventory-cell__name"><?= $tokenTitle !== '' ? $tokenTitle : '—' ?></div>

                <div class="token-inventory-cell__view">
                    <div class="token-inventory-cell__comment"><?= $tokenComment !== '' ? $tokenComment : '—' ?></div>
                </div>
                <button type="button" class="token-inventory-cell__edit-btn" title="Редактировать">✎</button>

                <form class="token-inventory-cell__form" method="POST" action="">
                    <input type="hidden" name="action_id" value="edit-comment-token">
                    <input type="hidden" name="token_id" value="<?= (int)$token['token_id'] ?>">
                    <textarea
                        name="text"
                        class="token-inventory-cell__textarea"
                        rows="3"
                        placeholder="Комментарий мастера..."
                    ><?= $tokenComment ?></textarea>
                    <div class="token-inventory-cell__actions">
                        <button type="submit" class="token-inventory-cell__save">OK</button>
                        <button type="button" class="token-inventory-cell__cancel">✕</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</section>