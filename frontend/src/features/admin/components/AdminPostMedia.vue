<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { ImagePlus, Loader2, X } from 'lucide-vue-next'
import { useAuthStore } from '@/features/auth/store'
import { useUploadMedia, useUpdateProgress } from '../useCmsApi'
import type { ProgressPost } from '@/features/fundraising/types'

// Diary multimedia for one post: a photo gallery (add several at once, remove) and a
// YouTube link. Admin-only. Every change sends the full ordered `media_ids` list.
const props = defineProps<{ post: Pick<ProgressPost, 'id' | 'title' | 'photos' | 'videoId'> }>()

const { t } = useI18n()
const auth = useAuthStore()
const { mutateAsync: upload } = useUploadMedia()
const { mutate: updatePost, mutateAsync: updatePostAsync } = useUpdateProgress()

// Local, immediately-updated order of photo ids. Successive edits build on this rather
// than on the (refetching) server copy, so quick removals can't resurrect a photo.
const ids = ref<number[]>([])
watch(() => props.post.photos, (list) => { ids.value = (list ?? []).map((p) => p.id) }, { immediate: true })
const photos = computed(() => {
  const byId = new Map((props.post.photos ?? []).map((p) => [p.id, p]))
  return ids.value.map((id) => byId.get(id)).filter((p) => p !== undefined)
})

function saveIds(next: number[]) {
  ids.value = next
  return updatePostAsync({ id: props.post.id, media_ids: next })
}
const uploading = ref(0)
const uploadError = ref(false)
const input = ref<HTMLInputElement | null>(null)

const toUrl = (id?: string | null) => (id ? `https://youtu.be/${id}` : '')
const videoUrl = ref(toUrl(props.post.videoId))
const videoError = ref(false)
// Follow server data (e.g. static preview → API payload, or after a save).
watch(() => props.post.videoId, (id) => { videoUrl.value = toUrl(id) })

async function onFiles(e: Event) {
  const files = [...((e.target as HTMLInputElement).files ?? [])]
  ;(e.target as HTMLInputElement).value = ''
  if (files.length === 0) return

  uploading.value = files.length
  uploadError.value = false
  const added: number[] = []
  try {
    // Sequential: keeps the chosen order and doesn't flood the server.
    for (const file of files) {
      const media = await upload({ file, altText: props.post.title })
      added.push(media.id)
      uploading.value--
    }
  } catch {
    uploadError.value = true // e.g. too large / not an image — keep what did upload
  } finally {
    uploading.value = 0
  }
  if (added.length > 0) await saveIds([...ids.value, ...added])
}

function remove(mediaId: number) {
  void saveIds(ids.value.filter((id) => id !== mediaId))
}

function saveVideo() {
  const value = videoUrl.value.trim()
  videoError.value = false
  updatePost(
    { id: props.post.id, video_url: value || null },
    { onError: () => { videoError.value = true } },
  )
}
</script>

<template>
  <div v-if="auth.isAuthenticated" class="mt-3 flex flex-col gap-2" data-testid="post-media">
    <div class="flex flex-wrap gap-2">
      <div v-for="ph in photos" :key="ph.id" class="relative" data-testid="post-photo">
        <img :src="ph.url" :alt="ph.alt ?? ''" class="w-16 h-16 object-cover rounded-lg" />
        <button
          type="button"
          class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-white border border-red-200 text-red-500 flex items-center justify-center"
          :aria-label="t('admin.delete')"
          @click="remove(ph.id)"
        >
          <X :size="12" />
        </button>
      </div>
      <button
        type="button"
        data-testid="post-photos-add"
        :disabled="uploading > 0"
        class="w-16 h-16 rounded-lg border-2 border-dashed border-emerald-300 text-emerald-600 flex flex-col items-center justify-center text-[10px] font-bold"
        @click="input?.click()"
      >
        <Loader2 v-if="uploading > 0" :size="18" class="animate-spin" />
        <ImagePlus v-else :size="18" />
        {{ uploading > 0 ? uploading : t('progress.addPhotos') }}
      </button>
      <input
        ref="input"
        type="file"
        accept="image/*"
        multiple
        class="hidden"
        data-testid="post-photos-input"
        @change="onFiles"
      />
    </div>

    <p v-if="uploadError" class="text-[11px] text-red-500">{{ t('progress.uploadFailed') }}</p>

    <label class="flex items-center gap-2">
      <span class="text-xs font-bold text-gray-500 whitespace-nowrap">{{ t('progress.videoLabel') }}</span>
      <input
        v-model="videoUrl"
        data-testid="post-video-url"
        type="url"
        placeholder="https://youtu.be/…"
        class="flex-1 border rounded-lg px-2 py-1.5 text-xs outline-none"
        :class="videoError ? 'border-red-400' : 'border-gray-200 focus:border-emerald-400'"
        @change="saveVideo"
      />
    </label>
    <p v-if="videoError" class="text-[11px] text-red-500">{{ t('progress.videoInvalid') }}</p>
  </div>
</template>
