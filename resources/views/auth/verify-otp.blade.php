<x-guest-layout>
    <div class="mb-4">
        <h1 class="text-lg font-semibold text-etugon-navy">Verify Your Email (6-Digit OTP)</h1>
        <p class="mt-1 text-sm text-gray-600">
            We sent a 6-digit verification code to <span class="font-medium text-gray-900">{{ $user->email }}</span>.
            Enter the code below within 10 minutes to confirm your email address.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 p-3 text-xs font-medium text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($devOtp)
        <div class="mb-4 rounded-md bg-etugon-gold/15 border border-etugon-gold/40 p-3 text-xs text-etugon-navy">
            <span class="font-semibold">Local Dev Testing Note (MAIL_MAILER=log):</span>
            Logged OTP code is <span class="font-mono font-bold tracking-wider">{{ $devOtp }}</span>.
        </div>
    @endif

    <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="otp_code" :value="__('6-Digit Verification Code')" />
            <x-text-input id="otp_code"
                          name="otp_code"
                          type="text"
                          inputmode="numeric"
                          maxlength="6"
                          pattern="[0-9]{6}"
                          :value="old('otp_code')"
                          required
                          autofocus
                          autocomplete="one-time-code"
                          placeholder="000000"
                          class="block mt-1 w-full text-center font-mono text-lg tracking-widest" />
            <x-input-error :messages="$errors->get('otp_code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end">
            <x-primary-button class="w-full justify-center">
                {{ __('Verify Code') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-5 pt-4 border-t border-gray-200 flex items-center justify-between gap-4">
        <form method="POST" action="{{ route('otp.resend') }}">
            @csrf
            <x-secondary-button type="submit">
                {{ __('Resend Code') }}
            </x-secondary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-etugon-blue hover:text-etugon-navy rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-etugon-blue">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
