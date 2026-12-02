import type { CrmField } from '@/crmConnections'

const ASK = 'Your CRM account manager gives it to you.'

/** What a partner needs to know about a field, by its key. Keys that mean the same share one text. */
const HINTS: Record<string, string> = {
  API_URL: `Address of your CRM, for example https://crm.example.com. ${ASK}`,
  API_URL_PUSH: 'Address the CRM takes new leads at.',
  API_URL_PULL: 'Address we ask for lead statuses and deposits.',
  API_PULL_URL: 'Address we ask for lead statuses and deposits.',
  API_DATA_URL: 'Address we ask for lead statuses and deposits.',
  API_TOKEN: `Secret token that lets us send leads to your CRM. ${ASK}`,
  API_KEY: `Secret key that lets us send leads to your CRM. ${ASK}`,
  API_USER: `Login of your API access. ${ASK}`,
  API_USERNAME: `Login of your API access. ${ASK}`,
  API_PASSWORD: `Password of your API access. ${ASK}`,
  API_LEAD_KEY: `Key for sending leads. ${ASK}`,
  API_CONVERSION_KEY: `Key for reading statuses and deposits. ${ASK}`,
  SECRET: `Secret that proves the leads come from you. ${ASK}`,
  CUSTOM_PASSWORD: `Password of your CRM account. ${ASK}`,
  ZAPIKEY: `Zoho API key. ${ASK}`,

  // Trackbox identifiers (ai, gi, ci in its API), issued together with the API access.
  AI: `Your affiliate ID in the CRM. ${ASK}`,
  GI: `Gateway ID in the CRM, issued together with the affiliate ID. ${ASK}`,
  CI: 'Campaign ID in the CRM. Leave the default unless your manager gave you another one.',

  AFFILIATE_ID: `Your affiliate ID in the CRM. ${ASK}`,
  AFF_ID: `Your affiliate ID in the CRM. ${ASK}`,
  AFF_CODE: `Your affiliate code in the CRM. ${ASK}`,
  A_AID: `Your affiliate ID in the CRM. ${ASK}`,
  USER_ID: `Your user ID in the CRM. ${ASK}`,
  CAMPAIGN_ID: `Campaign in the CRM that receives the leads. ${ASK}`,
  OFFER_ID: `Offer in the CRM that receives the leads. ${ASK}`,
  OFFER_NAME: 'Name of the offer in the CRM that receives the leads.',
  OFFER: 'Offer in the CRM that receives the leads.',
  OFFER_URL: 'Page of the offer, shown in the CRM next to the lead.',
  LANDING_URL: 'Page the lead came from, shown in the CRM next to the lead.',
  LANDING_NAME: 'Name of the page the lead came from.',
  LANDING_LANG: 'Language of the page the lead came from.',
  LANDING: 'Page the lead came from.',
  FUNNEL: 'Funnel the leads belong to in the CRM. Pick the name your manager gave you.',
  FUNNEL_NAME: 'Funnel the leads belong to in the CRM. Pick the name your manager gave you.',
  SOURCE: 'Where the leads come from. The CRM shows it in its reports.',
  SOURCE_ID: 'ID of the traffic source in the CRM.',
  SUB_SOURCE: 'Finer split of the source. The CRM shows it in its reports.',
  CAMPAIGN: 'Campaign name. The CRM shows it in its reports.',
  SUB_CAMPAIGN: 'Finer split of the campaign.',
  MEDIUM: 'Traffic channel, for example cpc or email. The CRM shows it in its reports.',
  TERM: 'Keyword the lead came from.',
  KEYWORD: 'Keyword the lead came from.',
  PLACEMENT: 'Place where the ad was shown.',
  REFERRER: 'Address of the page that sent the lead.',
  CLICK_ID: 'ID of the click the lead came from.',
  DOMAIN: 'Domain the leads are registered under in the CRM.',
  BRAND: 'Brand the leads belong to in the CRM.',
  GEO: 'Country the leads are for. Leave empty to send the country of each lead.',
  COUNTRY: 'Country the leads are for. Leave empty to send the country of each lead.',
  COUNTRY_CODE: 'Country the leads are for. Leave empty to send the country of each lead.',
  LANGUAGE: 'Language of the lead. Leave empty to send the language of each lead.',
  LANGUAGE_CODE: 'Language of the lead. Leave empty to send the language of each lead.',
  LANG: 'Language of the lead. Leave empty to send the language of each lead.',
  LOCALE: 'Language of the lead. Leave empty to send the language of each lead.',
  IP: 'IP address sent with the lead. Leave empty to send the address of each lead.',
  MPC_2: 'Free label that goes to the CRM with every lead.',
  MPC_4: 'Free label that goes to the CRM with every lead.',
  CUSTOM_1: 'Free label that goes to the CRM with every lead.',
  UTM_SOURCE: 'UTM source sent with every lead.',
  UTM_MEDIUM: 'UTM medium sent with every lead.',
  UTM_CAMPAIGN: 'UTM campaign sent with every lead.',
  ALT_PULL: 'Path used to check statuses. Change it only if your manager asks.',
  CUSTOM_CONVERSION: 'Path used to check deposits. Change it only if your manager asks.',
}

/** AFF_SUB, AFF_SUB2 … AFF_SUB20, SUB1, SUB_2: tracker labels that travel with the lead. */
const SUB_LABEL = /^(AFF_SUB|SUB)_?\d*$/

/**
 * The hint under a field's info icon. Every field gets one: a known key its own text,
 * anything else a plain pointer to where the value comes from.
 */
export function hintOf(field: CrmField): string {
  const known = HINTS[field.key]
  if (known) return known
  if (SUB_LABEL.test(field.key)) return 'Free label for your tracker. It goes to the CRM with every lead.'
  const mustFill = field.required && field.default === null
  return mustFill ? `Value from your CRM. ${ASK}` : 'Sent to the CRM with every lead. Leave empty if you are not sure.'
}
