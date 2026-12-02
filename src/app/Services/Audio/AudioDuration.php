<?php

namespace App\Services\Audio;

use Illuminate\Support\Facades\Process;
use RuntimeException;

// Mede a duração de um arquivo de áudio com o ffprobe.
//
// Por que a facade Process e não exec():
// - O comando vai como ARRAY: o caminho do arquivo é um argumento separado,
//   então um nome de arquivo malicioso não consegue injetar outro comando.
// - Nos testes, Process::fake() simula a resposta do ffprobe, sem precisar
//   de um áudio real.
class AudioDuration
{
    public function seconds(string $absolutePath): int
    {
        $result = Process::run([
            'ffprobe', '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $absolutePath,
        ]);

        $output = trim($result->output());

        // Arquivo corrompido, ou com extensão de áudio mas sem áudio dentro.
        if ($result->failed() || ! is_numeric($output)) {
            throw new RuntimeException('Não foi possível ler a duração do áudio.');
        }

        // O ffprobe devolve segundos com casas decimais ("95.512000").
        // Arredonda para cima, como a cobrança.
        return (int) ceil((float) $output);
    }
}
