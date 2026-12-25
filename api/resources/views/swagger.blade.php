<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VELO7 API · Swagger UI</title>
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui.css"
          integrity="sha384-z/AtSaOHGn5MJ5auAHXUypohywlIWLBZo1jeGmhdpVIbCnFhxAH92cwdV41oyINc"
          crossorigin="anonymous">
    <script defer
            src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.36.0/swagger-ui-bundle.js"
            integrity="sha384-fUpRgC19yPykTqzdrUbdAg8NTiu16NEKf9U12J+IJWCg8/1mEI8f2+PEIz60Wyd+"
            crossorigin="anonymous"></script>
</head>
<body>
    <main id="swagger-ui" data-spec="{{ route('swagger.spec', absolute: false) }}"></main>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('swagger-ui');
            SwaggerUIBundle({
                domNode: container,
                url: container.dataset.spec,
                validatorUrl: null,
                docExpansion: 'list',
            });
        });
    </script>
</body>
</html>
