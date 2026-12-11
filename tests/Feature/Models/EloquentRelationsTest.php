<?php

use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\KritikSaran;
use App\Models\Pendaftaran;
use App\Models\Pengumuman;
use App\Models\PeriodeOprec;
use App\Models\ProfilBemp;
use App\Models\ProgramKerja;
use App\Models\Rapat;
use App\Models\User;

it('maps BEMP models to their schema tables and primary keys', function () {
    $models = [
        [new Divisi, 'divisi', 'id_divisi'],
        [new PeriodeOprec, 'periode_oprec', 'id_periode'],
        [new Pendaftaran, 'pendaftaran', 'id_pendaftaran'],
        [new Rapat, 'rapat', 'id_rapat'],
        [new Absensi, 'absensi', 'id_absensi'],
        [new Pengumuman, 'pengumuman', 'id_pengumuman'],
        [new KritikSaran, 'kritik_saran', 'id_kritik_saran'],
        [new ProgramKerja, 'program_kerja', 'id_program_kerja'],
        [new ProfilBemp, 'profil_bemp', 'id_profil'],
    ];

    foreach ($models as [$model, $table, $primaryKey]) {
        expect($model->getTable())->toBe($table)
            ->and($model->getKeyName())->toBe($primaryKey);
    }
});

it('uses the foreign keys defined by the BEMP schema for its relationships', function () {
    $relationships = [
        [(new User)->division(), 'id_divisi', Divisi::class],
        [(new User)->registration(), 'id_user', Pendaftaran::class],
        [(new User)->createdMeetings(), 'dibuat_oleh', Rapat::class],
        [(new User)->attendances(), 'id_user', Absensi::class],
        [(new User)->recordedAttendances(), 'dicatat_oleh', Absensi::class],
        [(new User)->announcements(), 'dibuat_oleh', Pengumuman::class],
        [(new User)->workPrograms(), 'dibuat_oleh', ProgramKerja::class],
        [(new Divisi)->firstChoiceApplications(), 'id_divisi_1', Pendaftaran::class],
        [(new Divisi)->secondChoiceApplications(), 'id_divisi_2', Pendaftaran::class],
        [(new Divisi)->acceptedApplications(), 'id_divisi_diterima', Pendaftaran::class],
        [(new PeriodeOprec)->registrations(), 'id_periode', Pendaftaran::class],
        [(new Pendaftaran)->period(), 'id_periode', PeriodeOprec::class],
        [(new Pendaftaran)->user(), 'id_user', User::class],
        [(new Pendaftaran)->firstChoiceDivision(), 'id_divisi_1', Divisi::class],
        [(new Pendaftaran)->secondChoiceDivision(), 'id_divisi_2', Divisi::class],
        [(new Pendaftaran)->acceptedDivision(), 'id_divisi_diterima', Divisi::class],
        [(new Rapat)->division(), 'id_divisi', Divisi::class],
        [(new Rapat)->creator(), 'dibuat_oleh', User::class],
        [(new Rapat)->attendances(), 'id_rapat', Absensi::class],
        [(new Absensi)->meeting(), 'id_rapat', Rapat::class],
        [(new Absensi)->user(), 'id_user', User::class],
        [(new Absensi)->recorder(), 'dicatat_oleh', User::class],
        [(new Pengumuman)->author(), 'dibuat_oleh', User::class],
        [(new ProgramKerja)->author(), 'dibuat_oleh', User::class],
    ];

    foreach ($relationships as [$relationship, $foreignKey, $relatedModel]) {
        expect($relationship->getForeignKeyName())->toBe($foreignKey)
            ->and($relationship->getRelated())->toBeInstanceOf($relatedModel);
    }
});
