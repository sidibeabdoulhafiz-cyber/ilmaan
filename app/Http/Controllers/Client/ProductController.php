<?php

namespace App\Http\Controllers\Client;

use App\Actions\Products\PurchaseProduct;
use App\Actions\Products\RedeemAccessCode;
use App\Http\Controllers\Controller;
use App\Models\DigitalProduct;
use App\Models\ProductLicense;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The client's digital products (CDC 9.3): purchase, access code, secured download. */
class ProductController extends Controller
{
    /** Minutes a download link stays valid. */
    public const LINK_MINUTES = 10;

    public function index(Request $request): View
    {
        $licenses = ProductLicense::query()->where('user_id', $this->user($request)->id)
            ->with('product.entity', 'invoice')->latest()->get();

        return view('client.products.index', ['licenses' => $licenses]);
    }

    public function create(DigitalProduct $product): View
    {
        abort_unless($product->isForSale(), 404);

        return view('client.products.buy', ['product' => $product]);
    }

    public function store(Request $request, DigitalProduct $product, PurchaseProduct $purchase): RedirectResponse
    {
        abort_unless($product->isForSale(), 404);
        $license = $purchase($this->user($request), $product);

        return $license->invoice !== null && ! $license->isActive()
            ? redirect()->route('client.invoices.show', $license->invoice)
            : redirect()->route('client.products');
    }

    public function redeem(Request $request, RedeemAccessCode $redeem): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $redeem($this->user($request), $data['code']);

        return redirect()->route('client.products')->with('status', __('products.redeemed'));
    }

    /** Hands out a short-lived signed link to the file (CDC 15: private storage, signed links). */
    public function download(ProductLicense $license): RedirectResponse
    {
        Gate::authorize('use', $license);
        abort_if($license->product->file_path === null, 404);
        if ($license->downloadsLeft() === 0) {
            return back()->withErrors(['download' => __('products.no_downloads_left')]);
        }

        return redirect()->to(URL::temporarySignedRoute('client.products.file', now()->addMinutes(self::LINK_MINUTES), ['license' => $license]));
    }

    public function file(ProductLicense $license): Response
    {
        Gate::authorize('use', $license);
        $product = $license->product;
        abort_unless($product->file_path !== null && Storage::disk('local')->exists($product->file_path), 404);

        $counted = DB::transaction(function () use ($license, $product): bool {
            $locked = ProductLicense::query()->lockForUpdate()->findOrFail($license->id);
            if ($product->max_downloads !== null && $locked->download_count >= $product->max_downloads) {
                return false;
            }
            $locked->forceFill(['download_count' => $locked->download_count + 1, 'last_downloaded_at' => now()])->save();

            return true;
        });
        abort_unless($counted, 403, __('products.no_downloads_left'));

        $name = str($product->title)->slug()->append('.'.pathinfo($product->file_path, PATHINFO_EXTENSION))->toString();

        return Storage::disk('local')->download($product->file_path, $name);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
