<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\PermintaanTukar;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PermintaanTukarService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $requester, array $attributes): PermintaanTukar
    {
        if ($requester->role !== 'assistant') {
            throw new AuthorizationException('Hanya Asisten Praktikum yang dapat mengajukan pertukaran shift.');
        }

        $validated = Validator::make($attributes, [
            'jadwal_asal_id' => ['required', 'integer', 'exists:jadwals,id'],
            'jadwal_tujuan_id' => ['required', 'integer', 'exists:jadwals,id'],
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'jadwal_asal_id.required' => 'Jadwal asal wajib dipilih.',
            'jadwal_asal_id.exists' => 'Jadwal asal tidak ditemukan.',
            'jadwal_tujuan_id.required' => 'Jadwal tujuan wajib dipilih.',
            'jadwal_tujuan_id.exists' => 'Jadwal tujuan tidak ditemukan.',
            'alasan.required' => 'Alasan pertukaran wajib diisi.',
            'alasan.max' => 'Alasan pertukaran maksimal 1000 karakter.',
        ])->validate();

        return DB::transaction(function () use ($requester, $validated): PermintaanTukar {
            $scheduleIds = [(int) $validated['jadwal_asal_id'], (int) $validated['jadwal_tujuan_id']];
            sort($scheduleIds);

            $schedules = Jadwal::query()
                ->whereKey($scheduleIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $source = $schedules->get((int) $validated['jadwal_asal_id']);
            $target = $schedules->get((int) $validated['jadwal_tujuan_id']);

            if ($source === null) {
                throw ValidationException::withMessages([
                    'jadwal_asal_id' => 'Jadwal asal tidak ditemukan.',
                ]);
            }

            if ($target === null) {
                throw ValidationException::withMessages([
                    'jadwal_tujuan_id' => 'Jadwal tujuan tidak ditemukan.',
                ]);
            }

            if ((int) $source->asisten_id !== (int) $requester->getKey()) {
                throw ValidationException::withMessages([
                    'jadwal_asal_id' => 'Jadwal asal harus merupakan jadwal milik Anda.',
                ]);
            }

            if ((int) $source->getKey() === (int) $target->getKey()) {
                throw ValidationException::withMessages([
                    'jadwal_tujuan_id' => 'Jadwal tujuan tidak boleh sama dengan jadwal asal.',
                ]);
            }

            if ((int) $target->asisten_id === (int) $requester->getKey()) {
                throw ValidationException::withMessages([
                    'jadwal_tujuan_id' => 'Jadwal tujuan harus dimiliki asisten lain.',
                ]);
            }

            $hasActiveRequest = PermintaanTukar::query()
                ->whereIn('status', [
                    PermintaanTukar::STATUS_PENDING_RECEIVER,
                    PermintaanTukar::STATUS_PENDING_COORDINATOR,
                ])
                ->where(function ($query) use ($source, $target): void {
                    $query->whereIn('jadwal_asal_id', [$source->getKey(), $target->getKey()])
                        ->orWhereIn('jadwal_tujuan_id', [$source->getKey(), $target->getKey()]);
                })
                ->exists();

            if ($hasActiveRequest) {
                throw ValidationException::withMessages([
                    'jadwal_asal_id' => 'Salah satu jadwal masih memiliki permintaan pertukaran yang sedang diproses.',
                ]);
            }

            return PermintaanTukar::create([
                'pengaju_id' => $requester->getKey(),
                'penerima_id' => $target->asisten_id,
                'jadwal_asal_id' => $source->getKey(),
                'jadwal_tujuan_id' => $target->getKey(),
                'tanggal_pengajuan' => now(),
                'status' => PermintaanTukar::STATUS_PENDING_RECEIVER,
                'alasan' => trim($validated['alasan']),
            ]);
        });
    }

    public function approveByReceiver(User $receiver, PermintaanTukar $permintaanTukar): PermintaanTukar
    {
        return DB::transaction(function () use ($receiver, $permintaanTukar): PermintaanTukar {
            $lockedRequest = $this->lockRequest($permintaanTukar);

            $this->ensureReceiver($receiver, $lockedRequest);
            $this->ensureStatus(
                $lockedRequest,
                PermintaanTukar::STATUS_PENDING_RECEIVER,
                'Permintaan pertukaran tidak sedang menunggu persetujuan penerima.',
            );
            $this->lockValidSchedules($lockedRequest);

            $lockedRequest->status = PermintaanTukar::STATUS_PENDING_COORDINATOR;
            $lockedRequest->save();

            return $lockedRequest;
        });
    }

    public function rejectByReceiver(User $receiver, PermintaanTukar $permintaanTukar): PermintaanTukar
    {
        return DB::transaction(function () use ($receiver, $permintaanTukar): PermintaanTukar {
            $lockedRequest = $this->lockRequest($permintaanTukar);

            $this->ensureReceiver($receiver, $lockedRequest);
            $this->ensureStatus(
                $lockedRequest,
                PermintaanTukar::STATUS_PENDING_RECEIVER,
                'Permintaan pertukaran tidak sedang menunggu persetujuan penerima.',
            );

            $lockedRequest->status = PermintaanTukar::STATUS_REJECTED;
            $lockedRequest->save();

            return $lockedRequest;
        });
    }

    public function cancel(User $requester, PermintaanTukar $permintaanTukar): PermintaanTukar
    {
        return DB::transaction(function () use ($requester, $permintaanTukar): PermintaanTukar {
            $lockedRequest = $this->lockRequest($permintaanTukar);

            if ((int) $lockedRequest->pengaju_id !== (int) $requester->getKey()) {
                throw new AuthorizationException('Anda hanya dapat membatalkan permintaan pertukaran milik sendiri.');
            }

            if (! in_array($lockedRequest->status, [
                PermintaanTukar::STATUS_PENDING_RECEIVER,
                PermintaanTukar::STATUS_PENDING_COORDINATOR,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permintaan yang masih menunggu persetujuan yang dapat dibatalkan.',
                ]);
            }

            $lockedRequest->status = PermintaanTukar::STATUS_CANCELLED;
            $lockedRequest->save();

            return $lockedRequest;
        });
    }

    public function decideByCoordinator(
        User $coordinator,
        PermintaanTukar $permintaanTukar,
        string $decision,
        ?string $note = null,
    ): PermintaanTukar {
        if ($coordinator->role !== 'coordinator') {
            throw new AuthorizationException('Hanya Koordinator Lab yang dapat memutuskan pertukaran shift.');
        }

        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan pertukaran tidak valid.',
            ]);
        }

        $note = filled($note) ? trim($note) : null;

        return DB::transaction(function () use ($coordinator, $permintaanTukar, $decision, $note): PermintaanTukar {
            $lockedRequest = $this->lockRequest($permintaanTukar);

            $this->ensureStatus(
                $lockedRequest,
                PermintaanTukar::STATUS_PENDING_COORDINATOR,
                'Permintaan pertukaran tidak sedang menunggu persetujuan koordinator.',
            );

            [$source, $target] = $this->lockValidSchedules($lockedRequest);

            if ($decision === 'reject') {
                $lockedRequest->forceFill([
                    'status' => PermintaanTukar::STATUS_REJECTED,
                    'koordinator_id' => $coordinator->getKey(),
                    'catatan_koordinator' => $note,
                ])->save();

                return $lockedRequest;
            }

            $requesterId = (int) $lockedRequest->pengaju_id;
            $receiverId = (int) $lockedRequest->penerima_id;

            if ($this->hasScheduleConflict($receiverId, $source, $target)) {
                throw ValidationException::withMessages([
                    'pertukaran' => 'Penerima memiliki jadwal lain yang bertabrakan dengan jadwal asal setelah pertukaran.',
                ]);
            }

            if ($this->hasScheduleConflict($requesterId, $target, $source)) {
                throw ValidationException::withMessages([
                    'pertukaran' => 'Pengaju memiliki jadwal lain yang bertabrakan dengan jadwal tujuan setelah pertukaran.',
                ]);
            }

            if ($this->hasLaboratoryConflict($source, $target)) {
                throw ValidationException::withMessages([
                    'pertukaran' => 'Jadwal asal bertabrakan dengan penggunaan laboratorium lain setelah pertukaran.',
                ]);
            }

            if ($this->hasLaboratoryConflict($target, $source)) {
                throw ValidationException::withMessages([
                    'pertukaran' => 'Jadwal tujuan bertabrakan dengan penggunaan laboratorium lain setelah pertukaran.',
                ]);
            }

            $source->asisten_id = $receiverId;
            $source->save();

            $target->asisten_id = $requesterId;
            $target->save();

            $lockedRequest->forceFill([
                'status' => PermintaanTukar::STATUS_APPROVED,
                'koordinator_id' => $coordinator->getKey(),
                'catatan_koordinator' => $note,
            ])->save();

            return $lockedRequest;
        });
    }

    private function lockRequest(PermintaanTukar $permintaanTukar): PermintaanTukar
    {
        $lockedRequest = PermintaanTukar::query()
            ->whereKey($permintaanTukar->getKey())
            ->lockForUpdate()
            ->first();

        if ($lockedRequest === null) {
            throw ValidationException::withMessages([
                'status' => 'Permintaan pertukaran tidak ditemukan.',
            ]);
        }

        return $lockedRequest;
    }

    private function ensureReceiver(User $receiver, PermintaanTukar $permintaanTukar): void
    {
        if ((int) $permintaanTukar->penerima_id !== (int) $receiver->getKey()) {
            throw new AuthorizationException('Hanya asisten penerima yang dapat merespons permintaan pertukaran ini.');
        }
    }

    private function ensureStatus(PermintaanTukar $permintaanTukar, string $expectedStatus, string $message): void
    {
        if ($permintaanTukar->status !== $expectedStatus) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    /**
     * @return array{0: Jadwal, 1: Jadwal}
     */
    private function lockValidSchedules(PermintaanTukar $permintaanTukar): array
    {
        $scheduleIds = [(int) $permintaanTukar->jadwal_asal_id, (int) $permintaanTukar->jadwal_tujuan_id];
        sort($scheduleIds);

        $schedules = Jadwal::query()
            ->whereKey($scheduleIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $source = $schedules->get((int) $permintaanTukar->jadwal_asal_id);
        $target = $schedules->get((int) $permintaanTukar->jadwal_tujuan_id);

        if ($source === null || $target === null) {
            throw ValidationException::withMessages([
                'pertukaran' => 'Jadwal yang akan dipertukarkan sudah tidak tersedia.',
            ]);
        }

        if (
            (int) $source->asisten_id !== (int) $permintaanTukar->pengaju_id
            || (int) $target->asisten_id !== (int) $permintaanTukar->penerima_id
        ) {
            throw ValidationException::withMessages([
                'pertukaran' => 'Kepemilikan jadwal sudah berubah sehingga pertukaran tidak dapat diproses.',
            ]);
        }

        return [$source, $target];
    }

    private function hasScheduleConflict(int $assistantId, Jadwal $slot, Jadwal $otherSchedule): bool
    {
        return Jadwal::query()
            ->where('asisten_id', $assistantId)
            ->whereNotIn('id', [$slot->getKey(), $otherSchedule->getKey()])
            ->where('hari', $slot->hari)
            ->where('waktu_mulai', '<', $slot->waktu_selesai)
            ->where('waktu_selesai', '>', $slot->waktu_mulai)
            ->exists();
    }

    private function hasLaboratoryConflict(Jadwal $slot, Jadwal $otherSchedule): bool
    {
        if ($slot->laboratorium_id === null) {
            return false;
        }

        return Jadwal::query()
            ->where('laboratorium_id', $slot->laboratorium_id)
            ->whereNotIn('id', [$slot->getKey(), $otherSchedule->getKey()])
            ->where('hari', $slot->hari)
            ->where('waktu_mulai', '<', $slot->waktu_selesai)
            ->where('waktu_selesai', '>', $slot->waktu_mulai)
            ->exists();
    }
}
