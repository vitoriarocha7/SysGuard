<?php

declare(strict_types=1);
?>
<section class="error-card" aria-labelledby="error-title">
    <span class="error-code" aria-hidden="true"><?= e($code) ?></span>
    <p class="eyebrow">SysGuard</p>
    <h1 id="error-title">Não foi possível concluir</h1>
    <p class="muted"><?= e($message) ?></p>

    <?php if ($code === '419'): ?>
        <div class="info-strip info-strip-compact">
            <span class="info-strip-icon" aria-hidden="true">⌁</span>
            <div>
                <strong>Sua sessão pode ter expirado.</strong>
                <p>Atualize a página e tente novamente. Nenhuma alteração foi aplicada sem o token válido.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-actions">
        <a class="button button-primary" href="<?= e(url('login')) ?>">Ir para o login</a>
        <a class="button button-ghost" href="<?= e(url('dashboard')) ?>">Meu painel</a>
    </div>
</section>
