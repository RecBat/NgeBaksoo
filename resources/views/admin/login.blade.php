<x-seller-layout title="Masuk penjual" :inline-errors="['email', 'password']">
    <div class="seller-login">
        <h1>Masuk penjual</h1>
        <p class="section-caption">Khusus pengelola NgeBaksoo.</p>

        <form method="post" action="{{ route('login.store') }}" class="panel order-form">
            @csrf

            <div class="form-field">
                <label for="login-email">Email</label>
                <input class="field" id="login-email" name="email" type="email" autocomplete="username" required autofocus
                    value="{{ is_string(old('email')) ? old('email') : '' }}"
                    @error('email') aria-invalid="true" aria-describedby="login-email-error" @enderror>
                <x-field-error name="email" id="login-email-error" />
            </div>

            <div class="form-field">
                <label for="login-password">Kata sandi</label>
                <input class="field" id="login-password" name="password" type="password" autocomplete="current-password" required
                    @error('password') aria-invalid="true" aria-describedby="login-password-error" @enderror>
                <x-field-error name="password" id="login-password-error" />
            </div>

            <x-button type="submit">Masuk</x-button>
        </form>
    </div>
</x-seller-layout>