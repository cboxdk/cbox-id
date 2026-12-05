@extends('errors.layout')
{{--
    A SIGNED LINK THAT NO LONGER HOLDS is a 403 too, and "Access denied, contact your
    administrator" was the wrong sentence for it: the invitee whose invitation link is a week
    old has no administrator and nothing to reload. It says what happened and who to ask.
    The status and the refusal are unchanged; nothing was looked up to decide it.
--}}
@php($spentLink = isset($exception) && $exception instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException)
@section('code', '403')
@section('title', $spentLink ? __('errors.link.title') : __('errors.403.title'))
@section('message', $spentLink ? __('errors.link.message') : __('errors.403.message'))
@if ($spentLink)
    @section('reload', 'none')
@endif
