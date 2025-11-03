import { useState, useEffect } from 'react';
import { FormsList } from './components/FormsList';
import { FormBuilder } from './components/FormBuilder';
import { EntriesList } from './components/EntriesList';
import { Settings } from './components/Settings';

declare global {
  interface Window {
    mrfAdmin: {
      apiUrl: string;
      nonce: string;
      adminUrl: string;
      pluginUrl: string;
      version: string;
    };
  }
}

function App() {
  const [currentPage, setCurrentPage] = useState<'list' | 'builder' | 'entries' | 'settings'>('list');
  const [selectedFormId, setSelectedFormId] = useState<number | null>(null);

  useEffect(() => {
    // Parse URL to determine current page
    const params = new URLSearchParams(window.location.search);
    const page = params.get('page');
    
    if (page === 'my-rocket-forms-new') {
      setCurrentPage('builder');
      setSelectedFormId(null);
    } else if (page === 'my-rocket-forms-entries') {
      setCurrentPage('entries');
    } else if (page === 'my-rocket-forms-settings') {
      setCurrentPage('settings');
    } else {
      setCurrentPage('list');
    }
  }, []);

  const handleEditForm = (id: number) => {
    setSelectedFormId(id);
    setCurrentPage('builder');
  };

  const handleBackToList = () => {
    setCurrentPage('list');
    setSelectedFormId(null);
  };

  return (
    <div className="mrf-app">
      {currentPage === 'list' && (
        <FormsList onEditForm={handleEditForm} />
      )}
      
      {currentPage === 'builder' && (
        <FormBuilder formId={selectedFormId} onBack={handleBackToList} />
      )}
      
      {currentPage === 'entries' && (
        <EntriesList />
      )}
      
      {currentPage === 'settings' && (
        <Settings />
      )}
    </div>
  );
}

export default App;