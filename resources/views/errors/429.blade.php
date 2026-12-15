@extends('errors.layout')

@section('error_title', 'Too many requests')
@section('code', '429')
@section('heading', 'Busy for a moment')
@section('message', 'We are getting a lot of requests right now. Please wait a few seconds and reload the page.')
