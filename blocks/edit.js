/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n'
import { useBlockProps, InspectorControls } from '@wordpress/block-editor'
import { Notice, PanelBody, RangeControl, SelectControl, Spinner, ToggleControl } from '@wordpress/components'
import { useEffect, useState } from '@wordpress/element'
import apiFetch from '@wordpress/api-fetch'
import { addQueryArgs } from '@wordpress/url'

/**
 * Internal dependencies
 */
import metadata from './block.json'
import './editor.scss'

const SITES_PATH = '/ms-featured-image/v1/sites'
const PLACEHOLDER_URL = 'https://placeholdit.com/600x400/dddddd/999999'
const MIN_COLUMNS = 1
const MAX_COLUMNS = 6

const sizeOptions = metadata.attributes.size.enum.map((value) => ({ label: value, value }))

/**
 * The block editor view: a live preview of the network's sites.
 *
 * @param {Object}   props
 * @param {Object}   props.attributes
 * @param {Function} props.setAttributes
 * @return {JSX.Element} Element to render.
 */
export default function Edit ({ attributes, setAttributes }) {
  const { columns, size, showPlaceholder } = attributes
  const [sites, setSites] = useState([])
  const [error, setError] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    setLoading(true)
    apiFetch({ path: addQueryArgs(SITES_PATH, { size }) })
      .then((data) => {
        setSites(Array.isArray(data) ? data : [])
        setError(null)
      })
      .catch((err) => setError(err?.message || __('This block only works on WordPress multisite networks.', 'ms-featured-image')))
      .finally(() => setLoading(false))
  }, [size])

  const blockProps = useBlockProps({ className: `container-fluid multisite-grid-columns-${columns}` })

  const inspector = (
    <InspectorControls>
      <PanelBody title={__('Grid Settings', 'ms-featured-image')}>
        <RangeControl
          label={__('Columns', 'ms-featured-image')}
          value={columns}
          onChange={(value) => setAttributes({ columns: value })}
          min={MIN_COLUMNS}
          max={MAX_COLUMNS}
        />
        <SelectControl
          label={__('Image size', 'ms-featured-image')}
          value={size}
          options={sizeOptions}
          onChange={(value) => setAttributes({ size: value })}
        />
        <ToggleControl
          label={__('Show placeholder for missing images', 'ms-featured-image')}
          checked={showPlaceholder}
          onChange={(value) => setAttributes({ showPlaceholder: value })}
        />
      </PanelBody>
    </InspectorControls>
  )

  if (loading || error || sites.length === 0) {
    return (
      <div {...blockProps}>
        {inspector}
        {loading && <Spinner />}
        {!loading && (
          <Notice status="warning" isDismissible={false}>
            {error || __('No sites found in the multisite network.', 'ms-featured-image')}
          </Notice>
        )}
      </div>
    )
  }

  return (
    <>
      {inspector}
      <section {...blockProps}>
        <header>
          <h2>{__('Sites in the network', 'ms-featured-image')}</h2>
        </header>
        <article>
          <div className="row">
            {sites.map((site) => {
              const image = site.image || (showPlaceholder ? PLACEHOLDER_URL : '')
              return (
                <div key={site.blog_id} className="col-xs-12 col-sm-6 col-md-4">
                  <figure>
                    <figcaption>{site.name}</figcaption>
                    {image && <img src={image} alt={site.name} />}
                  </figure>
                </div>
              )
            })}
          </div>
        </article>
      </section>
    </>
  )
}
