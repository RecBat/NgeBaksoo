<x-seller-layout title="Masuk penjual" :inline-errors="['email', 'password']">
    <section class="seller-login">
        <header class="order-page__heading">
            <h1>Masuk sebagai penjual</h1>
            <p class="section-caption">Gunakan akun penjual untuk membuka antrean pesanan.</p>
        </header>

        <form class="panel order-form" method="post" action="{{ route('admin.authenticate') }}">
            @csrf

            <div class="form-field">
                <label for="seller-email">Email</label>
                <input id="seller-email" name="email" class="field" type="email" autocomplete="username"
                    value="{{ is_string(old('email')) ? old('email') : '' }}" required
                    @error('email') aria-invalid="true" aria-describedby="seller-email-error" @enderror>
                <x-field-error name="email" id="seller-email-error" />
            </div>

            <div class="form-field">
                <label for="seller-password">Kata sandi</label>
                <input id="seller-password" name="password" class="field" type="password" autocomplete="current-password" required
                    @error('password') aria-invalid="true" aria-describedby="seller-password-error" @enderror>
                <x-field-error name="password" id="seller-password-error" />
            </div>

            <x-button type="submit">Masuk</x-button>
        </form>
    </section>
</x-seller-layout>
