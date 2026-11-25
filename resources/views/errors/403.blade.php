@extends('errors.layout')
@section('code', '403')
@section('heading', 'Akses ditolak')
@section('message', $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Peran Anda tidak memiliki hak akses ke halaman atau aksi ini.')
