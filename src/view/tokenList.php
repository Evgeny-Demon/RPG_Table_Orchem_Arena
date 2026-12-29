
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

<!-- игроки -->
                
                   <section class="players-section">

                    <h2>Игроки компании</h2>

                    <?php if (empty($array_players)): ?>

                        <div class="players-empty">
                            Пока никто не подключился к компании.
                        </div>

                    <?php else: ?>

                        <div class="players-grid">

                            <?php foreach ($array_players as $player): ?>

                                <?php
                                $playerId    = (int)($player['player_id'] ?? 0);
                                $playerLogin = htmlspecialchars(
                                    (string)($player['player_login'] ?? ''),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                $personName  = htmlspecialchars(
                                    (string)($player['person_name'] ?? ''),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                                <div class="player-card">

                                    <div class="player-card-left">

                                        <div class="player-card-info">
                                            <h3><?= $personName !== '' ? $personName : 'Без имени' ?></h3>
                                            <p class="player-login"><?= $playerLogin !== '' ? $playerLogin : '—' ?></p>
                                        </div>

                                        <form method="POST">

                                            <input type="hidden" name="action_id" value="give-token-to-player">
                                            <input type="hidden" name="player_id" value="<?= $playerId ?>">

                                            <div class="form-group">
                                                <label for="token-for-<?= $playerId ?>">Токен</label>
                                                <select id="token-for-<?= $playerId ?>" name="token_id">
                                                    <?php foreach ($array_tokens as $availableToken): ?>
                                                        <?php
                                                        $availableId   = (int)($availableToken['token_id'] ?? 0);
                                                        $availableName = htmlspecialchars(
                                                            (string)($availableToken['token_name'] ?? ''),
                                                            ENT_QUOTES,
                                                            'UTF-8'
                                                        );
                                                        ?>
                                                        <option value="<?= $availableId ?>">
                                                            <?= $availableName ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <button type="submit">Выдать</button>

                                        </form>

                                    </div>

                                                                        <?php
                                    /* Ищем в $array_tokens токен, у которого token_root_id == player_id.
                                       token_root_id фактически ссылается на игрока-владельца. */
                                    $playerTokenSrc  = '';
                                    $playerTokenName = '';

                                    foreach ($array_tokens as $ownedToken) {
                                        if ((int)($ownedToken['token_root_id'] ?? 0) !== $playerId) {
                                            continue;
                                        }

                                        $playerTokenName = (string)($ownedToken['token_name'] ?? '');
                                        if ($playerTokenName === '') {
                                            break;
                                        }

                                        $tokenPath = COMPAIN_DIR . '/' . $active_compain_name . '/tokens/';

                                        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                                            $candidate = $tokenPath . $playerTokenName . '.' . $ext;

                                            if (file_exists($candidate)) {
                                                $imageData = base64_encode(file_get_contents($candidate));
                                                $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
                                                $mimeTypes = [
                                                    'jpg'  => 'image/jpeg',
                                                    'jpeg' => 'image/jpeg',
                                                    'png'  => 'image/png',
                                                    'webp' => 'image/webp'
                                                ];
                                                $playerTokenSrc = 'data:' . $mimeTypes[$extension] . ';base64,' . $imageData;
                                                break;
                                            }
                                        }
                                        break;
                                    }
                                    ?>

                                    <div class="player-token-slot <?= $playerTokenSrc !== '' ? 'has-token' : '' ?>">
                                        <?php if ($playerTokenSrc !== ''): ?>
                                            <img src="<?= $playerTokenSrc ?>"
                                                 alt="<?= htmlspecialchars($playerTokenName, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php endif; ?>
                                    </div>
                                        </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>


</body>
</html>