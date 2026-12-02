<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Testes em tests/Feature sobem a aplicação Laravel (TestCase) e recriam
// o banco a cada teste (RefreshDatabase): um teste nunca vê dados de outro.
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
