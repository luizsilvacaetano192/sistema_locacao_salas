import { ExternalLink, FileText, X } from 'lucide-react';
import { useEffect } from 'react';
export default function TermsModal({open,title,version,url,onClose}:{open:boolean;title:string;version?:string;url:string;onClose:()=>void}) {
 useEffect(()=>{if(!open)return; const k=(e:KeyboardEvent)=>e.key==='Escape'&&onClose(); document.body.style.overflow='hidden'; addEventListener('keydown',k); return()=>{document.body.style.overflow='';removeEventListener('keydown',k)}},[open,onClose]);
 if(!open)return null;
 return <div className="terms-modal-backdrop" onMouseDown={(e)=>e.target===e.currentTarget&&onClose()}><section className="terms-modal" role="dialog" aria-modal="true"><header className="terms-modal__header"><div><h2><FileText size={21}/>{title}</h2><p>Versão {version}</p></div><div className="terms-modal__actions"><a className="button button--secondary" href={url} target="_blank" rel="noreferrer"><ExternalLink size={17}/>Abrir em outra aba</a><button type="button" className="terms-modal__close" onClick={onClose}><X size={22}/></button></div></header><iframe className="terms-modal__document" src={url} title={title}/></section></div>
}
