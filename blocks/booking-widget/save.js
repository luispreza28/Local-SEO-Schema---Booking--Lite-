/**
 * WordPress dependencies
 */
import { useBlockProps } from '@wordpress/block-editor';

/**
 * Save component
 * 
 * Since this is a dynamic block that renders server-side,
 * we return null to indicate server-side rendering
 */
export default function save() {
    return null;
}
