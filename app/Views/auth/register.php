<?php

declare(strict_types=1);
?>
<section class="auth-card" aria-labelledby="register-title">
    <p class="eyebrow">Cadastro público</p>
    <h1 id="register-title">Criar conta</h1>
    <p class="muted">O cadastro cria automaticamente um perfil <strong>Funcionário</strong>. Perfis administrativos são provisionados apenas por script interno.</p>

    <form method="post" action="<?= e(url('register')) ?>" class="form-stack" novalidate>
        <?= csrf_field() ?>

        <div class="field<?= invalid_class($errors, 'nome') ?>">
            <label for="nome">Nome completo</label>
            <input
                type="text"
                id="nome"
                name="nome"
                value="<?= e($name) ?>"
                autocomplete="name"
                minlength="3"
                maxlength="100"
                required
                autofocus
                <?= isset($errors['nome']) ? 'aria-invalid="true" aria-describedby="error-nome"' : '' ?>
            >
            <?= field_error($errors, 'nome') ?>
        </div>

        <div class="field<?= invalid_class($errors, 'email') ?>">
            <label for="email">E-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($email) ?>"
                autocomplete="email"
                inputmode="email"
                maxlength="190"
                required
                <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="error-email"' : '' ?>
            >
            <?= field_error($errors, 'email') ?>
        </div>

        <div class="form-grid">
            <div class="field<?= invalid_class($errors, 'password') ?>">
                <label for="password">Senha</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="72"
                    required
                    <?= isset($errors['password']) ? 'aria-invalid="true" aria-describedby="error-password"' : '' ?>
                >
                <small class="field-hint">Mínimo de 8 caracteres, com letra e número.</small>
                <?= field_error($errors, 'password') ?>
            </div>

            <div class="field<?= invalid_class($errors, 'password_confirmation') ?>">
                <label for="password_confirmation">Confirmar senha</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="72"
                    required
                    <?= isset($errors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="error-password_confirmation"' : '' ?>
                >
                <?= field_error($errors, 'password_confirmation') ?>
            </div>
        </div>

        <button type="submit" class="button button-primary button-block">Criar conta</button>
    </form>

    <p class="auth-switch">Já possui uma conta? <a href="<?= e(url('login')) ?>">Entrar</a></p>
</section>
