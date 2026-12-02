import { API_URL, apiFetch, handleUnauthorized, toApiError, tokenStorage, ApiError } from '@/lib/api'
import type { Paginated, Transcription, TranscriptionStatus, User } from '@/types'

export function getMe(): Promise<User> {
  return apiFetch<User>('/me')
}

export function listTranscriptions(params: {
  status?: TranscriptionStatus
  page: number
}): Promise<Paginated<Transcription>> {
  // URLSearchParams monta a query string escapando os valores.
  const query = new URLSearchParams({ page: String(params.page) })
  if (params.status) {
    query.set('status', params.status)
  }
  return apiFetch<Paginated<Transcription>>(`/transcriptions?${query}`)
}

// Upload com XMLHttpRequest porque o fetch não informa o progresso do ENVIO.
// Mesmo cabeçalho, mesmo tratamento de erro e de 401 do apiFetch.
export function uploadTranscription(
  file: File,
  onProgress: (percent: number) => void,
): Promise<{ data: Transcription }> {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest()
    xhr.open('POST', `${API_URL}/transcriptions`)
    xhr.setRequestHeader('Accept', 'application/json')

    const token = tokenStorage.get()
    if (token) {
      xhr.setRequestHeader('Authorization', `Bearer ${token}`)
    }

    // Disparado várias vezes enquanto o arquivo sobe.
    xhr.upload.onprogress = (event) => {
      if (event.lengthComputable) {
        onProgress(Math.round((event.loaded / event.total) * 100))
      }
    }

    xhr.onload = () => {
      let body: unknown = null
      try {
        body = JSON.parse(xhr.responseText)
      } catch {
        // resposta sem JSON (ex.: 413 do Nginx em HTML): segue com body null
      }

      if (xhr.status >= 200 && xhr.status < 300) {
        resolve(body as { data: Transcription })
        return
      }
      if (xhr.status === 401) {
        handleUnauthorized()
      }
      // O Retry-After só é legível aqui porque a API o expõe no CORS (etapa 9).
      reject(toApiError(xhr.status, body, xhr.getResponseHeader('Retry-After')))
    }

    xhr.onerror = () => reject(new ApiError(0, 'Falha de rede. Verifique a conexão.'))

    // FormData: o mesmo formato de um <form enctype="multipart/form-data">.
    const form = new FormData()
    form.append('audio', file)
    xhr.send(form)
  })
}

export function getTranscription(id: number): Promise<{ data: Transcription }> {
  return apiFetch<{ data: Transcription }>(`/transcriptions/${id}`)
}

export function deleteTranscription(id: number): Promise<void> {
  return apiFetch<void>(`/transcriptions/${id}`, { method: 'DELETE' })
}

export function retryTranscription(id: number): Promise<{ data: Transcription }> {
  return apiFetch<{ data: Transcription }>(`/transcriptions/${id}/retry`, { method: 'POST' })
}

// Usado pelo polling: há algo que ainda pode mudar sozinho?
export function isInProgress(status: TranscriptionStatus): boolean {
  return status === 'pending' || status === 'processing'
}
