<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class NotarisInvoiceViewTest extends TestCase
{
    public function test_invoice_create_page_renders_with_dashboard_layout(): void
    {
        $this->actingAs(User::factory()->make())
            ->view('notaris.invoices.form', [
                'invoice' => null,
                'orders' => collect(),
                'accessibleServices' => collect(),
                'errors' => new ViewErrorBag(),
            ])
            ->assertSee('Buat Invoice');
    }
}
