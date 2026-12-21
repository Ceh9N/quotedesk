@props(['title'])
{{-- For clients and error pages. It uses no session, database or internal address. --}}
<!DOCTYPE html>
<html lang="en">
<x-head :title="$title" />
<body>
<main class="narrow">{{ $slot }}</main>
</body>
</html>
