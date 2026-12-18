<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderFile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class NotarisOrderViewTest extends TestCase
{
    public function test_order_detail_is_read_only_and_lists_files(): void
    {
        $order = new Order([
            'order_code' => 'NOT-TEST-00017',
            'client_name_snapshot' => 'Pemohon Uji',
            'client_type_snapshot' => 'perorangan',
            'client_phone_snapshot' => '08123456789',
            'client_address_snapshot' => 'Alamat uji',
            'title' => 'Pokok permohonan uji',
            'status' => 'Konsultasi',
        ]);
        $order->setAttribute('id', 17);
        $order->created_at = Carbon::parse('2026-12-01 10:00:00');
        $order->setRelation('processes', collect());
        $file = new OrderFile([
            'label' => 'Dokumen uji',
            'original_name' => 'dokumen.pdf',
            'size' => 1024,
        ]);
        $file->setAttribute('id', 23);
        $order->setRelation('files', collect([$file]));

        $this->actingAs(User::factory()->make())
            ->view('notaris.orders.show', [
                'order' => $order,
                'accessibleServices' => collect(),
                'errors' => new ViewErrorBag(),
            ])
            ->assertSee('Konsultasi')
            ->assertSee('dokumen.pdf')
            ->assertSee('Edit Pemesanan')
            ->assertDontSee('js-delete-notaris-file')
            ->assertDontSee('/status')
            ->assertDontSee('Hapus berkas');
    }

    public function test_order_edit_page_exposes_existing_file_management(): void
    {
        $order = new Order([
            'order_code' => 'NOT-TEST-00017',
            'client_name_snapshot' => 'Pemohon Uji',
            'client_type_snapshot' => 'perorangan',
            'client_phone_snapshot' => '08123456789',
            'client_address_snapshot' => 'Alamat uji',
            'title' => 'Pokok permohonan uji',
            'status' => 'Konsultasi',
        ]);
        $order->setAttribute('id', 17);
        $file = new OrderFile([
            'label' => 'Dokumen uji',
            'original_name' => 'dokumen.pdf',
            'path' => 'orders/17/dokumen.pdf',
            'size' => 1024,
        ]);
        $file->setAttribute('id', 23);
        $order->setRelation('processes', collect());
        $order->setRelation('files', collect([$file]));

        $this->actingAs(User::factory()->make())
            ->view('notaris.orders.edit', [
                'order' => $order,
                'services' => collect(),
                'ptActions' => [],
                'accessibleServices' => collect(),
                'errors' => new ViewErrorBag(),
            ])
            ->assertSee('name="status"', false)
            ->assertSee('existing_files[23][replacement]', false)
            ->assertSee('js-delete-notaris-order-file')
            ->assertDontSee('remove_files[]')
            ->assertSee('Tambah Berkas')
            ->assertSee('Dokumen uji');
    }
}
