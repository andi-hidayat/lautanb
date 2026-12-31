<div
    x-data="{
        signature: @js(auth()->user()?->getSignatureDataUrl()),
        init() {
            if (this.signature) {
                $wire.$set('data.creator_signature', this.signature)
            }
        },
        clearSignature() {
            const canvas = this.$refs.signatureCanvas
            canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height)
            this.signature = null
            $wire.$set('data.creator_signature', null)
        }
    }"
    class="rounded-xl border border-slate-300 bg-white p-4 dark:border-slate-700 dark:bg-slate-900"
>
    <div class="mb-3">
        <p class="text-sm font-semibold text-slate-900 dark:text-white">Tanda Tangan Pembuat</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()?->name }}</p>
    </div>

    <div class="grid grid-cols-1 gap-4">
        <div>
            <canvas
                x-ref="signatureCanvas"
                x-init="
                    const canvas = $el
                    const context = canvas.getContext('2d')
                    let drawing = false

                    const resizeCanvas = () => {
                        const ratio = window.devicePixelRatio || 1
                        canvas.width = canvas.offsetWidth * ratio
                        canvas.height = canvas.offsetHeight * ratio
                        context.scale(ratio, ratio)

                        if (signature) {
                            const image = new Image()
                            image.onload = () => context.drawImage(image, 0, 0, canvas.offsetWidth, canvas.offsetHeight)
                            image.src = signature
                        }
                    }

                    resizeCanvas()
                    window.addEventListener('resize', resizeCanvas)
                "
                x-on:pointerdown="
                    drawing = true
                    context.beginPath()
                    context.moveTo($event.offsetX, $event.offsetY)
                "
                x-on:pointermove="
                    if (! drawing) return
                    context.lineTo($event.offsetX, $event.offsetY)
                    context.stroke()
                "
                x-on:pointerup="
                    drawing = false
                    signature = canvas.toDataURL('image/png')
                    $wire.$set('data.creator_signature', signature)
                "
                x-on:pointerleave="drawing = false"
                class="h-40 w-full touch-none rounded-lg border border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-950"
            ></canvas>

            <button type="button" x-on:click="clearSignature" class="mt-2 rounded-lg border border-red-300 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-700 dark:text-red-300 dark:hover:bg-red-950/40">
                Kosongkan
            </button>
        </div>

    </div>
</div>
