<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{config('l5-swagger.documentations.'.$documentation.'.api.title')}}</title>
    <link rel="stylesheet" type="text/css" href="{{ l5_swagger_asset($documentation, 'swagger-ui.css') }}">
    <link rel="icon" type="image/png" href="{{ l5_swagger_asset($documentation, 'favicon-32x32.png') }}" sizes="32x32"/>
    <link rel="icon" type="image/png" href="{{ l5_swagger_asset($documentation, 'favicon-16x16.png') }}" sizes="16x16"/>
    <style>
    html
    {
        box-sizing: border-box;
        overflow: -moz-scrollbars-vertical;
        overflow-y: scroll;
    }
    *,
    *:before,
    *:after
    {
        box-sizing: inherit;
    }

    body {
      margin:0;
      background: #fafafa;
    }

    .store-context {
      max-width: 1460px;
      margin: 1rem auto 0;
      padding: 0 20px;
      font: 14px system-ui, sans-serif;
    }
    .store-context input {
      font: inherit;
      margin: 0 .5rem;
      padding: .35rem;
    }

    .swagger-ui .sham-cash-currency-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: .5rem;
    }

    .swagger-ui .sham-cash-currency-buttons button[aria-pressed="true"] {
      background: #164e75;
      border-color: #164e75;
      color: #fff;
    }

    .swagger-ui .sham-cash-currency-buttons button:focus-visible {
      outline: 2px solid #164e75;
      outline-offset: 3px;
    }
    </style>
</head>

<body>
<div class="store-context">
    <label for="store-slug">Store slug</label>
    <input id="store-slug" type="text" autocomplete="off" aria-describedby="store-hint">
    <span id="store-hint">Leave empty to use your assigned store or the default storefront.</span>
    <label for="branch-slug">Branch slug</label>
    <input id="branch-slug" type="text" autocomplete="off" aria-describedby="branch-hint">
    <span id="branch-hint">Leave empty to use the assigned branch or main.</span>
    <a href="{{ route('panel.index', absolute: false) }}">لوحات الإدارة</a>
</div>
<div id="swagger-ui"></div>

<script src="{{ l5_swagger_asset($documentation, 'swagger-ui-bundle.js') }}"></script>
<script src="{{ l5_swagger_asset($documentation, 'swagger-ui-standalone-preset.js') }}"></script>
<script>
    const ShamCashCurrencyButtons = () => ({
        wrapComponents: {
            JsonSchema_string: (Original, { React }) => (props) => {
                const { schema, value, disabled, onChange } = props;
                if (!schema?.get?.('x-sham-cash-currency-buttons')) {
                    return React.createElement(Original, props);
                }

                const labels = { USD: 'دولار أمريكي (USD)', SYP: 'ليرة سورية (SYP)' };
                const selected = value || schema.get('default');
                return React.createElement(
                    'div',
                    { className: 'sham-cash-currency-buttons', role: 'group', 'aria-label': 'عملة الدفع' },
                    [...schema.get('enum')].map((code) => React.createElement('button', {
                        key: code,
                        type: 'button',
                        className: 'btn',
                        disabled,
                        'aria-pressed': selected === code,
                        onClick: () => onChange(code),
                    }, labels[code] ?? code)),
                );
            },
        },
    });

    window.onload = function() {
        // Build a system
        const ui = SwaggerUIBundle({
            dom_id: '#swagger-ui',
            url: "{!! $urlToDocs !!}",
            operationsSorter: {!! isset($operationsSorter) ? '"' . $operationsSorter . '"' : 'null' !!},
            configUrl: {!! isset($configUrl) ? '"' . $configUrl . '"' : 'null' !!},
            validatorUrl: {!! isset($validatorUrl) ? '"' . $validatorUrl . '"' : 'null' !!},
            oauth2RedirectUrl: "{{ route('l5-swagger.'.$documentation.'.oauth2_callback', [], $useAbsolutePath) }}",

            requestInterceptor: function(request) {
                request.headers['X-CSRF-TOKEN'] = '{{ csrf_token() }}';
                const url = new URL(request.url, window.location.href);
                const store = document.getElementById('store-slug').value.trim();
                const branch = document.getElementById('branch-slug').value.trim();
                if (url.origin === window.location.origin && url.pathname.startsWith('/api/')
                    && !['/api/login', '/api/reg'].includes(url.pathname)) {
                    if (store) request.headers['X-Store'] = store;
                    if (branch) request.headers['X-Branch'] = branch;
                }
                return request;
            },

            presets: [
                SwaggerUIBundle.presets.apis,
                SwaggerUIStandalonePreset
            ],

            plugins: [
                SwaggerUIBundle.plugins.DownloadUrl,
                ShamCashCurrencyButtons,
            ],

            layout: "StandaloneLayout",
            docExpansion : "{!! config('l5-swagger.defaults.ui.display.doc_expansion', 'none') !!}",
            deepLinking: true,
            filter: {!! config('l5-swagger.defaults.ui.display.filter') ? 'true' : 'false' !!},
            persistAuthorization: "{!! config('l5-swagger.defaults.ui.authorization.persist_authorization') ? 'true' : 'false' !!}",

        })

        window.ui = ui

        @if(in_array('oauth2', array_column(config('l5-swagger.defaults.securityDefinitions.securitySchemes'), 'type')))
        ui.initOAuth({
            usePkceWithAuthorizationCodeGrant: "{!! (bool)config('l5-swagger.defaults.ui.authorization.oauth2.use_pkce_with_authorization_code_grant') !!}"
        })
        @endif
    }
</script>
</body>
</html>
