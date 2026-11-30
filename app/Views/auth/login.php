<?php

declare(strict_types=1);
?>
<section class="auth-card" aria-labelledby="login-title">
    <p class="eyebrow">Acesso seguro</p>
    <h1 id="login-title">Entrar no SysGuard</h1>
    <p class="muted">Use suas credenciais corporativas para acessar a central de chamados.</p>

    <?php if (!empty($loggedOut)): ?>
        <div class="alert alert-success" role="status">
            <span class="alert-icon" aria-hidden="true">✓</span>
            <span>Sessão encerrada com sucesso.</span>
        </div>
    <?php endif; ?>

    <?php if (isset($errors['geral'])): ?>
        <div class="alert alert-error" role="alert">
            <span class="alert-icon" aria-hidden="true">!</span>
            <span><?= e($errors['geral']) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login')) ?>" class="form-stack" novalidate>
        <?= csrf_field() ?>

        <div class="field<?= invalid_class($errors, 'email') ?>">
            <label for="email">E-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($email) ?>"
                autocomplete="username"
                inputmode="email"
                maxlength="190"
                required
                autofocus
                <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="error-email"' : '' ?>
            >
            <?= field_error($errors, 'email') ?>
        </div>

        <div class="field<?= invalid_class($errors, 'password') ?>">
            <label for="password">Senha</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
                <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="error-password"' : '' ?>
            >
            <?= field_error($errors, 'password') ?>
        </div>

        <button type="submit" class="button button-primary button-block">Entrar</button>
    </form>

    <p class="auth-switch">Ainda não tem acesso? <a href="<?= e(url('register')) ?>">Criar conta de funcionário</a></p>

    <div class="security-note">
        <span class="security-note-icon" aria-hidden="true">⌁</span>
        <span>Sua sessão expira após 30 minutos de inatividade. Tentativas inválidas são limitadas.</span>
    </div>
</section>
