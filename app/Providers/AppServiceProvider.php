<?php

namespace App\Providers;

use App\Services\ReadonlyFieldValidator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register ReadonlyFieldValidator as a singleton
        $this->app->singleton(ReadonlyFieldValidator::class, function ($app) {
            return new ReadonlyFieldValidator();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register custom Blade directive for initializing readonly fields
        Blade::directive('readonlyInit', function ($expression) {
            return "<?php
                \$readonlyValidator = app(\App\Services\ReadonlyFieldValidator::class);
                \$readonlyFields = $expression;
                \$_readonlyToken = \$readonlyValidator->initialize(\$readonlyFields);
            ?>";
        });

        // Register custom Blade directive for readonly input fields
        Blade::directive('readonly', function ($expression) {
            return "<?php
                \$__readonlyArgs = [$expression];
                \$__fieldName = \$__readonlyArgs[0] ?? null;
                \$__fieldValue = \$__readonlyArgs[1] ?? null;
                echo '<input type=\"hidden\" name=\"' . e(\$__fieldName) . '\" value=\"' . e(\$__fieldValue) . '\">';
                echo '<input type=\"text\" value=\"' . e(\$__fieldValue) . '\" readonly class=\"readonly-field\" disabled>';
            ?>";
        });

        // Register custom Blade directive for the readonly token
        Blade::directive('readonlyToken', function () {
            return "<?php
                if (isset(\$_readonlyToken)) {
                    echo '<input type=\"hidden\" name=\"_readonly_token\" value=\"' . e(\$_readonlyToken) . '\">';
                }
            ?>";
        });

        // Register custom Blade directive for readonly select fields
        Blade::directive('readonlySelect', function ($expression) {
            return "<?php
                \$__selectArgs = $expression;
                \$__selectFieldName = \$__selectArgs[0] ?? null;
                \$__selectOptions = \$__selectArgs[1] ?? [];
                \$__selectSelectedValue = \$__selectArgs[2] ?? null;
                echo '<input type=\"hidden\" name=\"' . e(\$__selectFieldName) . '\" value=\"' . e(\$__selectSelectedValue) . '\">';
                echo '<select disabled class=\"readonly-field\">';
                foreach (\$__selectOptions as \$value => \$label) {
                    \$selected = (\$value == \$__selectSelectedValue) ? 'selected' : '';
                    echo '<option value=\"' . e(\$value) . '\" ' . \$selected . '>' . e(\$label) . '</option>';
                }
                echo '</select>';
            ?>";
        });
    }
}
