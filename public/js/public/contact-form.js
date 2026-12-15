/* Form kontak client-side: validasi, counter kata/karakter, dan buka langsung Email/WhatsApp tanpa submit API. */
document.addEventListener('alpine:init', () => {
  const subjects = ['Pendaftaran Sertifikasi', 'Kerja Sama', 'Informasi', 'Masukan dan Saran'];
  const channels = ['Email', 'WhatsApp'];

  function countWords(text) {
    const trimmed = text.trim();
    return trimmed ? trimmed.split(/\s+/u).length : 0;
  }

  function renderTemplate(template, values) {
    return template.replace(/\{([a-z_]+)\}/g, (match, key) => values[key] ?? match);
  }

  Alpine.data('contactForm', (destination) => ({
    errors: {},
    message: '',
    channel: 'Email',
    dirty: false,
    verifying: false,

    init() {
      this.warnHandler = (event) => {
        if (!this.dirty) return;
        event.preventDefault();
        event.returnValue = '';
      };
      window.addEventListener('beforeunload', this.warnHandler);
    },
    destroy() {
      window.removeEventListener('beforeunload', this.warnHandler);
    },
    get wordCount() {
      return countWords(this.message);
    },
    markDirty() {
      this.dirty = true;
    },
    onChannelChange() {
      delete this.errors.email;
      delete this.errors.phone;
    },
    async submit() {
      const data = new FormData(this.$root);
      const input = {
        subject: String(data.get('subject') ?? ''),
        name: String(data.get('name') ?? ''),
        institution: String(data.get('institution') ?? ''),
        channel: this.channel || String(data.get('channel') ?? 'Email'),
        phone: String(this.$root.querySelector('[name="phone"]')?.value ?? ''),
        email: String(this.$root.querySelector('[name="email"]')?.value ?? ''),
        message: String(data.get('message') ?? ''),
      };

      const nextErrors = {};
      if (!subjects.includes(input.subject)) nextErrors.subject = 'Pilih subjek pesan yang tersedia.';
      if (!input.name.trim() || input.name.trim().length > 100) nextErrors.name = 'Isi nama lengkap, maksimal 100 karakter.';
      if (!input.institution.trim() || input.institution.trim().length > 150) nextErrors.institution = 'Isi instansi atau tulis Mandiri, maksimal 150 karakter.';
      if (!channels.includes(input.channel)) {
        nextErrors.channel = 'Pilih kanal hubungi yang tersedia.';
      } else if (input.channel === 'Email') {
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.email.trim()) || input.email.trim().length > 254) {
          nextErrors.email = 'Isi alamat email yang valid, misalnya nama@instansi.com.';
        }
      } else {
        const digits = input.phone.replace(/\D/g, '');
        if (!/^[+\d\s()-]+$/.test(input.phone) || digits.length < 8 || digits.length > 15) {
          nextErrors.phone = 'Isi nomor WhatsApp yang valid (8–15 digit), misalnya 0812-3456-7890 atau 6281234567890.';
        }
      }
      if (!input.message.trim() || input.message.length > 5000 || countWords(input.message) > 1000) {
        nextErrors.message = 'Isi pesan, maksimal 1.000 kata dan 5.000 karakter.';
      }

      this.errors = nextErrors;
      const first = Object.keys(nextErrors)[0];
      if (first) {
        this.$root.querySelector(`[name="${first}"]`)?.focus();
        return;
      }

      if (destination.turnstileEnabled) {
        const token = String(data.get('cf-turnstile-response') ?? '');
        if (!token) {
          this.errors = { turnstile: 'Selesaikan verifikasi keamanan terlebih dahulu.' };
          return;
        }

        this.verifying = true;
        try {
          const response = await fetch(destination.verifyUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
              'X-CSRF-TOKEN': destination.csrfToken,
            },
            body: JSON.stringify({ 'cf-turnstile-response': token }),
          });
          if (!response.ok) {
            this.errors = { turnstile: 'Verifikasi keamanan gagal. Silakan coba lagi.' };
            if (window.turnstile) window.turnstile.reset();
            return;
          }
        } catch {
          this.errors = { turnstile: 'Verifikasi keamanan gagal. Silakan coba lagi.' };
          return;
        } finally {
          this.verifying = false;
        }
      }

      this.dirty = false;

      if (input.channel === 'Email') {
        const body = [
          `Subjek: ${input.subject}`,
          `Nama: ${input.name.trim()}`,
          `Instansi: ${input.institution.trim()}`,
          `Email: ${input.email.trim()}`,
          '',
          input.message.trim(),
        ].join('\n');

        const mailtoUrl = `mailto:${destination.email}?subject=${encodeURIComponent(`${input.subject} — ${input.name.trim()}`)}&body=${encodeURIComponent(body)}`;
        window.location.href = mailtoUrl;
        return;
      }

      const defaultWhatsappBody = [
        `Subjek: ${input.subject}`,
        `Nama: ${input.name.trim()}`,
        `Instansi: ${input.institution.trim()}`,
        `Nomor WhatsApp: ${input.phone.trim()}`,
        '',
        input.message.trim(),
      ].join('\n');

      const whatsappBody = destination.whatsappContactTemplate
        ? renderTemplate(destination.whatsappContactTemplate, {
            subject: input.subject,
            name: input.name.trim(),
            institution: input.institution.trim(),
            phone: input.phone.trim(),
            email: '',
            channel: 'WhatsApp',
            preference: 'WhatsApp',
            message: input.message.trim(),
            brand_name: destination.brandName || 'LSP TIK Global',
          })
        : defaultWhatsappBody;

      const whatsappUrl = `https://wa.me/${destination.whatsappNumber}?text=${encodeURIComponent(whatsappBody)}`;
      window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
    },
  }));
});
