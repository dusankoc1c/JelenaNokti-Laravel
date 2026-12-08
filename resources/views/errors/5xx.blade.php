@extends('errors.layout')

@section('title', 'Greška na sajtu')
@section('code', $exception->getStatusCode())
@section('heading', 'Nešto nije u redu')
@section('text', 'Došlo je do greške na našoj strani. Pokušajte ponovo za nekoliko minuta.')
