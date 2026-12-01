import { cmsText } from '../../../../../config/cmsText'
import { loadVeratagAdminConfig } from '../../../../../config/loadVeratagAdminConfig'
import { Button } from '../../../../shared/form/button/Button'
import './setup-required-section.css'

export function SetupRequiredSection() {
  const config = loadVeratagAdminConfig()

  function handleOpenSettings() {
    if (config.settingsPageUrl === '') {
      return
    }

    window.location.href = config.settingsPageUrl
  }

  return (
    <section className="veratag-panel veratag-setup-required-section">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">Setup Required: Connect to the vera[tag] Platform</h2>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">
          {cmsText.cmsPhrase08}
          to the vera[tag] platform has been configured. To complete the connection between your
          {cmsText.cmsPhrase09}
          dashboard and configure the required API key in the{' '}
          <a href={config.settingsPageUrl}>Settings</a> tab.
        </p>

        <div className="veratag-settings-actions veratag-settings-actions--end">
          <Button
            buttonText="Open Settings"
            disabled={config.settingsPageUrl === ''}
            onClick={handleOpenSettings}
          />
        </div>
      </div>
    </section>
  )
}
