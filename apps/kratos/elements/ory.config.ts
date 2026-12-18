import type { OryClientConfiguration } from "@ory/elements-react"

const config: OryClientConfiguration = {
  sdk: {
    // Pages replace this with the host that opened the UI. An empty value is
    // ignored: dev then uses http://localhost:3000 and prod the internal Kratos URL.
    url: "",
  },
  intl: {
    locale: "en",
    customTranslations: {
      en: {
        "forms.label.recover-account": "Forgot password?",
      },
    },
  },
  project: {
    default_redirect_url: "/redirect",
    error_ui_url: "/auth/error",
    name: "Rider",
    registration_enabled: true,
    verification_enabled: true,
    recovery_enabled: true,
    registration_ui_url: "/auth/registration",
    verification_ui_url: "/auth/verification",
    recovery_ui_url: "/auth/recovery",
    login_ui_url: "/auth/login",
    settings_ui_url: "/settings",
    default_locale: "en",
    enabled_locales: ["en", "ru"],
    locale_behavior: "force_default",
    translations: [],
  },
}

export default config
