<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Observability Gateway</title>
    <script src="/js/tailwindcss.js"></script>
</head>
<body class="bg-gray-900 text-gray-100 font-sans antialiased flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md bg-gray-800 rounded-lg p-8 border border-gray-700 shadow-xl">
        <h1 class="text-2xl font-bold mb-6 text-center text-blue-400">Observability Gateway</h1>
        
        @if(isset($errors) && $errors->any())
            <div class="mb-4 p-3 bg-red-900 border border-red-700 text-red-200 rounded text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-300 mb-2">Email</label>
                <input type="email" id="email" name="email" value="admin@example.com" required autofocus
                    class="w-full px-3 py-2 bg-gray-900 border border-gray-700 rounded text-gray-100 focus:outline-none focus:border-blue-500">
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-300 mb-2">Password</label>
                <input type="password" id="password" name="password" value="password123" required
                    class="w-full px-3 py-2 bg-gray-900 border border-gray-700 rounded text-gray-100 focus:outline-none focus:border-blue-500">
            </div>

            <button type="submit"
                class="w-full py-3 bg-blue-600 hover:bg-blue-500 rounded font-semibold text-white transition duration-200">
                Accedi alla Dashboard
            </button>
        </form>
    </div>
</body>
</html>
