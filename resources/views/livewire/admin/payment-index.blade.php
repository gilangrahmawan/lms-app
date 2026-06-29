<?php

use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.admin')] class extends Component
{
    use WithPagination;

    public $search = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function confirmPayment($paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        $payment->update([
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        if ($payment->enrollment) {
            $payment->enrollment->update([
                'payment_status' => 'completed',
            ]);
        }

        session()->flash('success', 'Pembayaran #' . $payment->transaction_id . ' berhasil dikonfirmasi!');
    }

    public function rejectPayment($paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        $payment->update([
            'status' => 'failed',
            'paid_at' => null,
        ]);

        if ($payment->enrollment) {
            $payment->enrollment->update([
                'payment_status' => 'pending',
            ]);
        }

        session()->flash('success', 'Pembayaran #' . $payment->transaction_id . ' ditolak / dibatalkan.');
    }

    public function with(): array
    {
        $payments = Payment::with(['enrollment.user', 'enrollment.course'])
            ->when($this->search, function ($query) {
                $query->where('transaction_id', 'like', '%' . $this->search . '%')
                    ->orWhereHas('enrollment.user', function ($userQuery) {
                        $userQuery->where('name', 'like', '%' . $this->search . '%');
                    })
                    ->orWhereHas('enrollment.course', function ($courseQuery) {
                        $courseQuery->where('title', 'like', '%' . $this->search . '%');
                    });
            })
            ->latest()
            ->paginate(10);

        return [
            'payments' => $payments,
        ];
    }
}
?>

<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        Manajemen Pembayaran Kursus
    </h2>
</x-slot>

<div class="py-6 min-h-screen">
    <div class="mx-auto max-w-7xl space-y-6">
        
        <!-- Welcome banner -->
        <div class="rounded-2xl bg-gradient-to-r from-indigo-600 to-indigo-800 p-6 text-white shadow-lg">
            <h1 class="text-xl font-bold">Verifikasi Pembayaran Murid 💳</h1>
            <p class="mt-1 text-xs text-indigo-100">Review transfer manual murid, konfirmasi untuk mengaktifkan akses kelas mereka, atau tolak transaksi yang tidak valid.</p>
        </div>

        @if(session()->has('success'))
            <div class="p-4 rounded-xl shadow-sm border bg-green-50 border-green-200 text-green-800 flex items-center text-sm font-medium">
                <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <!-- Search header -->
            <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between gap-4">
                <div class="relative w-72">
                    <input wire:model.live="search" type="text" placeholder="Cari transaksi, murid, kelas..." class="w-full text-xs rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 pl-8 shadow-sm">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                </div>
            </div>

            @if($payments->isEmpty())
                <div class="p-12 text-center text-gray-500 italic text-sm">
                    Tidak ada transaksi pembayaran yang ditemukan.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-500">
                        <thead class="bg-gray-50 text-[10px] font-bold uppercase text-gray-700 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4">ID Transaksi</th>
                                <th class="px-6 py-4">Nama Siswa</th>
                                <th class="px-6 py-4">Kursus</th>
                                <th class="px-6 py-4">Nominal</th>
                                <th class="px-6 py-4">Bukti</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Tanggal Konfirmasi</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150">
                            @foreach($payments as $payment)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="px-6 py-4 font-bold text-gray-900">
                                        {{ $payment->transaction_id }}
                                        <span class="block font-normal text-[10px] text-gray-400 mt-0.5">{{ $payment->payment_method }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-bold text-gray-800 block">{{ $payment->enrollment?->user?->name ?? 'N/A' }}</span>
                                        <span class="text-[10px] text-gray-400 block">{{ $payment->enrollment?->user?->email ?? 'N/A' }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-gray-800 block">{{ $payment->enrollment?->course?->title ?? 'N/A' }}</span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-indigo-700">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($payment->proof_path)
                                            <a href="{{ asset('storage/' . $payment->proof_path) }}" target="_blank" class="inline-flex items-center px-2 py-1 bg-indigo-50 border border-indigo-200 rounded-lg text-[10px] font-bold text-indigo-700 hover:bg-indigo-100 transition">
                                                <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                Lihat Bukti
                                            </a>
                                        @else
                                            <span class="text-gray-400 italic text-[10px]">Belum dikirim</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase {{ $payment->status === 'completed' ? 'bg-green-150 text-green-800' : ($payment->status === 'pending' ? 'bg-amber-150 text-amber-800' : 'bg-red-150 text-red-800') }}">
                                            {{ $payment->status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600">
                                        {{ $payment->paid_at ? $payment->paid_at->format('d M Y - H:i') : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if($payment->status === 'pending')
                                            <div class="flex items-center justify-end space-x-2">
                                                <button wire:click="confirmPayment({{ $payment->id }})" class="px-2.5 py-1.5 bg-green-600 hover:bg-green-700 text-white text-[10px] font-bold rounded-lg transition shadow-sm">
                                                    Selesaikan Pembayaran
                                                </button>
                                                <button onclick="confirm('Apakah Anda yakin ingin menolak transaksi ini?') || event.stopImmediatePropagation()" wire:click="rejectPayment({{ $payment->id }})" class="px-2.5 py-1.5 bg-red-650 hover:bg-red-700 text-white text-[10px] font-bold rounded-lg transition shadow-sm">
                                                    Tolak
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-[10px] text-gray-400 font-medium">Selesai diproses</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-100">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
