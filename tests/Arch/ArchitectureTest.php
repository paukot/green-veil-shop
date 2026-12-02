<?php

declare(strict_types=1);

use App\Actions\Checkout\CheckoutData;
use App\Http\Controllers\Controller;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Offline\OfflineGateway;
use App\Payments\Stripe\StripeGateway;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Support\Facades\DB;

arch('app does not leave debugging statements')
    ->expect(['dd', 'dump', 'ray'])
    ->not->toBeUsed();

arch('every file declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('env() is only read in config files, so config:cache never changes behaviour')
    ->expect('env')
    ->not->toBeUsed();

arch('actions are final and do one thing through execute()')
    ->expect('App\Actions')
    ->classes()
    ->toBeFinal()
    ->toHaveMethod('execute')
    ->ignoring(CheckoutData::class);

arch('controllers are thin: named *Controller, extend the base controller, never touch DB directly')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toHaveSuffix('Controller')
    ->toExtend(Controller::class)
    ->not->toUse(DB::class)
    ->ignoring(Controller::class);

arch('models extend eloquent model')
    ->expect('App\Models')
    ->toExtend('Illuminate\Database\Eloquent\Model');

arch('money is an immutable value object')
    ->expect('App\Support\Money')
    ->toBeFinal()
    ->toBeReadonly();

arch('domain events fire only after the transaction that caused them commits')
    ->expect('App\Events')
    ->classes()
    ->toImplement(ShouldDispatchAfterCommit::class);

arch('payment drivers implement the gateway contract')
    ->expect([StripeGateway::class, OfflineGateway::class])
    ->toImplement(PaymentGateway::class);

arch('payment gateways are only reached through the payment manager or the container')
    ->expect(StripeGateway::class)
    ->not->toBeUsedIn('App\Http\Controllers');

arch('enums are string backed, so stored values stay readable')
    ->expect('App\Enums')
    ->toBeStringBackedEnums();
