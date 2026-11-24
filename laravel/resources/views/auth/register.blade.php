<x-auth-card title="新規登録">
    <p class="mb-4 text-sm text-gray-600">名前、メールアドレス、パスワードを入力してアカウントを作成します。</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">名前</label>
            <input id="name" name="name" type="text" required autofocus autocomplete="name"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                   value="{{ old('name') }}">
            @error('name')<div class="text-red-500 text-xs mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mt-4">
            <label for="email" class="block text-sm font-medium text-gray-700">メールアドレス</label>
            <input id="email" name="email" type="email" required autocomplete="username"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                   value="{{ old('email') }}">
            @error('email')<div class="text-red-500 text-xs mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mt-4">
            <label for="password" class="block text-sm font-medium text-gray-700">パスワード</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            @error('password')<div class="text-red-500 text-xs mt-1">{{ $message }}</div>@enderror
        </div>
        <div class="mt-4">
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">パスワード（確認）</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
        </div>
        <button type="submit" class="w-full mt-6 bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            登録してはじめる
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
        すでにアカウントをお持ちの方は
        <a href="{{ route('login') }}" class="text-blue-600 hover:underline">ログイン</a>
    </p>
</x-auth-card>
