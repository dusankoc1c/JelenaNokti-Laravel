@extends('errors.layout')

@section('title', 'Greška')
@section('code', $exception->getStatusCode())
@section('heading', 'Ova adresa ne može da se otvori')
@section('text', 'Proverite link ili se vratite na početnu stranicu.')
