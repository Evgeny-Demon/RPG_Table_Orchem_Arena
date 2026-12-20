
<section class="tokens-section">

    <h2>Библиотека токенов</h2>

    <div class="tokens-grid">

        <?php foreach ($array_tokens as $token): ?>

            <?php
            $tokenPath = COMPAIN_DIR . '/' . $active_compain_name . '/tokens/';
            $imageName = $token['token_name'];

            $fullPath = null;

            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                $candidate = $tokenPath . $imageName . '.' . $ext;

                if (file_exists($candidate)) {
                    $fullPath = $candidate;
                    break;
                }
            }

            $srcToken = '';

            if ($fullPath !== null) {
                $imageData = base64_encode(file_get_contents($fullPath));
                $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

                $mimeTypes = [
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png'  => 'image/png',
                    'webp' => 'image/webp'
                ];

                $mimeType = $mimeTypes[$extension];

                $srcToken = 'data:' . $mimeType . ';base64,' . $imageData;
            }

            $tokenName = htmlspecialchars($token['token_name'], ENT_QUOTES, 'UTF-8');
            ?>

            <div class="token-card">

                <?php if ($srcToken !== ''): ?>
                    <img src="<?= $srcToken ?>" alt="<?= $tokenName ?>">
                <?php else: ?>
                    <div class="token-image-empty">Нет изображения</div>
                <?php endif; ?>

                <h3><?= $tokenName ?></h3>

                <p>Комментарий: <?= (string)$token['master_comment'] ?></p>

                <form method="POST">
                    <input type="hidden" name="action_id" value="delete-token">
                    <input type="hidden" name="token_id"
                           value="<?= (int)$token['token_id'] ?>">
                    <input type="hidden" name="token_name" value="<?= (string)$tokenName ?>">
                    <button type="submit">Удалить</button>
                </form>

            </div>

        <?php endforeach; ?>

    </div>

</section>


</body>
</html>