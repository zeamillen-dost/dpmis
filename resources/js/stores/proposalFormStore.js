import { defineStore } from 'pinia'
import axios from 'axios';
import { ref} from 'vue'

export const useProposalFormStore = defineStore('proposalForm', {
  state: () => ({
     libMap: {},
    submissionId: null,
    currentStep: 0,
    implementingAgencies:[],
    endorsedConcepts: [],         
    selectedConcept: null,       
    formData: {
      step1: {
        concept_proposal: '',
        call_for_proposal: '',
        proposal_type: '',
        proposal_classification: ''
      },
      step2b: {
        // For submission Data
        revision_id: 0,
        proposal_code:"",
        public_title:"",
        scientific_title:"",
        description:"",
        implementing_agency_id:null,
        co_implementing_agency_ids:"",
        cooperating_agencies:"",
        research_type:0,
        hnrda_id:0,
        hnrda_item_id:0,
        sdg_ids:"",
        pillars_id:0,
        pareas_id:0,
        socioE_ids:"",
        portfolio_ids:"",
        executive_summary:"",
        introduction:"",
        rationale:"",
        scientific_framework:"",
        objectives:"",
        specific_objectives:"",
        literature:"",
        methodology:"",
        six_p_publication:"",
        six_p_patent:"",
        six_p_product:"",
        six_p_people:"",
        six_p_place:"",
        six_p_policy:"",
        expected_outcome:"",
        social_impact:"",
        economic_impact:"",
        beneficiaries:"",
        sustainability:"",
        gad_score:0,
        limitations:"",
        risks_assumptions:"",
        literature_cited:"",
        project_management:"",
        startup_background:"",  
        duration:0,
        target_start_date:"",
        target_completion_date:"",
        multi_year:0,
        project_year:0,
        program:0,
        first_project_id:0,
        monitoring_agency_ids:"",
        evaluating_agency_ids:"",
        proponent_agency_ids:"",
        other_implementing_agency:0,
        cl_ids:"",
        region_id:0,
        province_id:0,
        municipality_id:0,
        barangay_id:0,
        nationwide:"",
        region_ids:"",
        province_ids:"",
        municipality_ids:"",
        multi_country:0,
        countries:"",
        discussion:"",
        nonrd_id:0,
        researcher_id:0,
        marketing_commercial_viability:"",
        proposed_measure:"",
        results_rd_conducted:"",
        prexc_id:0,
        dost_outcome_id:0,
        pdp_id:0,
        pdp_item_id:0,
        function_id:0,

        six_ps:{
          // For 6Ps
          pub_isoscopus:"",
          pub_isoscopus_enabled:0,
          pub_highimpact:"",
          pub_highimpact_enabled:0,
          pub_industry:"",
          pub_industry_enabled:0,
          
          pat_volume:"",
          pat_volume_enabled:0,
          pat_success:"",
          pat_success_enabled:0,
          pat_globalPat:"",
          pat_globalPat_enabled:0,
          pat_um:"",
          pat_um_enabled:0,
          pat_citations:"",
          pat_citations_enabled:0,
          pat_percentCited:"",
          pat_percentCited_enabled:0,
          pat_umFiled:"",
          pat_umFiled_enabled:0,
          pat_umGranted:"",
          pat_umGranted_enabled:0,
          pat_ipFiled:"",
          pat_ipFiled_enabled:0,
          pat_granted:"",
          pat_granted_enabled:0,

          prod_rdIdeation:"",
          prod_rdIdeation_enabled:0,
          prod_techReadiness:"",
          prod_techReadiness_enabled:0,
          prod_trl1:"",
          prod_trl1_enabled:0,
          prod_trl2:"",
          prod_trl2_enabled:0,
          prod_trl3:"",
          prod_trl3_enabled:0,
          prod_trl4:"",
          prod_trl4_enabled:0,
          prod_trl5:"",
          prod_trl5_enabled:0,
          prod_trl6:"",
          prod_trl6_enabled:0,
          prod_trl7:"",
          prod_trl7_enabled:0,
          prod_trl8:"",
          prod_trl8_enabled:0,
          prod_trl9:"",
          prod_trl9_enabled:0,
          prod_investment:"",
          prod_investment_enabled:0,
          prod_rdTechtransfer:"",
          prod_rdTechtransfer_enabled:0,
          prod_rdExtension:"",
          prod_rdExtension_enabled:0,
          prod_integrated:"",
          prod_integrated_enabled:0,
          prod_canvasDev:"",
          prod_canvasDev_enabled:0,
          prod_rdCommercialized:"",
          prod_rdCommercialized_enabled:0,

          ppl_gradStudies:"",
          ppl_gradStudies_enabled:0,
          ppl_profDev:"",
          ppl_profDev_enabled:0,
          ppl_policies:"",
          ppl_policies_enabled:0,
          ppl_stMsmes:"",
          ppl_stMsmes_enabled:0,
          ppl_stiJobs:"",
          ppl_stiJobs_enabled:0,
          ppl_stStartups:"",
          ppl_stStartups_enabled:0,
          ppl_extension:"",
          ppl_extension_enabled:0,
          
          pp_projects:"",
          pp_projects_enabled:0,
          pp_incubatees:"",
          pp_incubatees_enabled:0,
          pp_investment:"",
          pp_investment_enabled:0,
          pp_pesoValue:"",
          pp_pesoValue_enabled:0,
          pp_privateS:"",
          pp_privateS_enabled:0,
          pp_industryCollab:"",
          pp_industryCollab_enabled:0,
          pp_commCollab:"",
          pp_commCollab_enabled:0,
          pp_grants:"",
          pp_grants_enabled:0,
          pp_umCommercialized:"",
          pp_umCommercialized_enabled:0,

          pol_policies:"",
          pol_policies_enabled:0,

        },
        submission:{}
      },
      component: {
        public_title: "",
        scientific_title: "",
        description: "",
        implementing_agency_id: null,
        co_implementing_agency_ids: "",
        cooperating_agencies: "",
        research_type: 0,
        target_start_date: "",
        target_completion_date: "",
        revision_id: 0,
        proposal_code:"",
        public_title:"",
        scientific_title:"",
        description:"",
        implementing_agency_id:null,
        co_implementing_agency_ids:"",
        cooperating_agencies:"",
        research_type:0,
        hnrda_id:0,
        hnrda_item_id:0,
        sdg_ids:"",
        pillars_id:0,
        pareas_id:0,
        socioE_ids:"",
        portfolio_ids:"",
        executive_summary:"",
        introduction:"",
        rationale:"",
        scientific_framework:"",
        objectives:"",
        specific_objectives:"",
        literature:"",
        methodology:"",
        six_p_publication:"",
        six_p_patent:"",
        six_p_product:"",
        six_p_people:"",
        six_p_place:"",
        six_p_policy:"",
        expected_outcome:"",
        social_impact:"",
        economic_impact:"",
        beneficiaries:"",
        sustainability:"",
        gad_score:0,
        limitations:"",
        risks_assumptions:"",
        literature_cited:"",
        project_management:"",
        startup_background:"",  
        duration:0,
        target_start_date:"",
        target_completion_date:"",
        multi_year:0,
        project_year:0,
        program:0,
        first_project_id:0,
        monitoring_agency_ids:"",
        evaluating_agency_ids:"",
        proponent_agency_ids:"",
        other_implementing_agency:0,
        cl_ids:"",
        region_id:0,
        province_id:0,
        municipality_id:0,
        barangay_id:0,
        nationwide:"",
        region_ids:"",
        province_ids:"",
        municipality_ids:"",
        multi_country:0,
        countries:"",
        discussion:"",
        nonrd_id:0,
        researcher_id:0,
        marketing_commercial_viability:"",
        proposed_measure:"",
        results_rd_conducted:"",
        prexc_id:0,
        dost_outcome_id:0,
        pdp_id:0,
        pdp_item_id:0,
        function_id:0,

        six_ps:{
          // For 6Ps
          pub_isoscopus:"",
          pub_isoscopus_enabled:0,
          pub_highimpact:"",
          pub_highimpact_enabled:0,
          pub_industry:"",
          pub_industry_enabled:0,
          
          pat_volume:"",
          pat_volume_enabled:0,
          pat_success:"",
          pat_success_enabled:0,
          pat_globalPat:"",
          pat_globalPat_enabled:0,
          pat_um:"",
          pat_um_enabled:0,
          pat_citations:"",
          pat_citations_enabled:0,
          pat_percentCited:"",
          pat_percentCited_enabled:0,
          pat_umFiled:"",
          pat_umFiled_enabled:0,
          pat_umGranted:"",
          pat_umGranted_enabled:0,
          pat_ipFiled:"",
          pat_ipFiled_enabled:0,
          pat_granted:"",
          pat_granted_enabled:0,

          prod_rdIdeation:"",
          prod_rdIdeation_enabled:0,
          prod_techReadiness:"",
          prod_techReadiness_enabled:0,
          prod_trl1:"",
          prod_trl1_enabled:0,
          prod_trl2:"",
          prod_trl2_enabled:0,
          prod_trl3:"",
          prod_trl3_enabled:0,
          prod_trl4:"",
          prod_trl4_enabled:0,
          prod_trl5:"",
          prod_trl5_enabled:0,
          prod_trl6:"",
          prod_trl6_enabled:0,
          prod_trl7:"",
          prod_trl7_enabled:0,
          prod_trl8:"",
          prod_trl8_enabled:0,
          prod_trl9:"",
          prod_trl9_enabled:0,
          prod_investment:"",
          prod_investment_enabled:0,
          prod_rdTechtransfer:"",
          prod_rdTechtransfer_enabled:0,
          prod_rdExtension:"",
          prod_rdExtension_enabled:0,
          prod_integrated:"",
          prod_integrated_enabled:0,
          prod_canvasDev:"",
          prod_canvasDev_enabled:0,
          prod_rdCommercialized:"",
          prod_rdCommercialized_enabled:0,

          ppl_gradStudies:"",
          ppl_gradStudies_enabled:0,
          ppl_profDev:"",
          ppl_profDev_enabled:0,
          ppl_policies:"",
          ppl_policies_enabled:0,
          ppl_stMsmes:"",
          ppl_stMsmes_enabled:0,
          ppl_stiJobs:"",
          ppl_stiJobs_enabled:0,
          ppl_stStartups:"",
          ppl_stStartups_enabled:0,
          ppl_extension:"",
          ppl_extension_enabled:0,
          
          pp_projects:"",
          pp_projects_enabled:0,
          pp_incubatees:"",
          pp_incubatees_enabled:0,
          pp_investment:"",
          pp_investment_enabled:0,
          pp_pesoValue:"",
          pp_pesoValue_enabled:0,
          pp_privateS:"",
          pp_privateS_enabled:0,
          pp_industryCollab:"",
          pp_industryCollab_enabled:0,
          pp_commCollab:"",
          pp_commCollab_enabled:0,
          pp_grants:"",
          pp_grants_enabled:0,
          pp_umCommercialized:"",
          pp_umCommercialized_enabled:0,

          pol_policies:"",
          pol_policies_enabled:0,

        },
        submission:{}
      },
      step3: [],
      step4: {},
      step5: {},
      step7: {},
    },
    libraries: {
      cfp: [],
      agencies: [],
      country: [],
      dostPillars: [],
      hnrda: [],
      hnrdaItems: [],
      municipality: [],
      portfolio: [],
      priorityAreas: [],
      province: [],
      region: [],
      sdg: [],
      socioeconomic: [],
    },
  }),
   getters: {
    endorsedConceptOptions(state) {
      return state.endorsedConcepts.map(item => ({
        value: item.concept.concept_id,
        label: item.concept.public_title || `Concept #${item.concept.concept_id}`,
        raw: item,
      }))
    },
  },
  actions: {
    setLibraries(libs) {
      this.libraries = {
        ...this.libraries,
        ...libs
      };
    },
    goToStep(step) {
      this.currentStep = step
    },
    updateStep(key, data) {  
      if (!data) return;
      const existing = this.formData[key];
      const updated = { ...existing }
      for (const field in data) {
        if (field === 'six_ps' && data[field] == null) {
          // Don't overwrite six_ps if null
          continue;
        }
        // If both are objects, merge deeply (optional)
        if (typeof data[field] === 'object' && typeof existing[field] === 'object' && data[field] !== null) {
          updated[field] = { ...existing[field], ...data[field] };
        } else {
          updated[field] = data[field];
        }
      }
      this.formData[key] = updated;
    },
    async saveStep(step,key) {
      if (!this.submissionId) {
        throw new Error('Submission ID not set')
      }

      let payload = {
        step,
        ...this.formData[key],
      }

      if (step === 1 && this.formData.step1.concept_proposal) {
        payload.concept_id = this.formData.step1.concept_proposal
      }
      if(step > 1){
        const proposal_type = this.formData.step1.proposal_type
        console.log("proposal_type", this.formData.step1);
        payload = {
          step,
          proposal_type,
          ...this.formData[key],
        }
        console.log("payload", payload);
      }

      if (step === 2 && typeof window !== 'undefined') {
        const sitesOfImplementation = window.sitesOfImplementation || [] // fallback if not defined

        payload.sites_of_implementation = sitesOfImplementation.map(site => ({
          country_id: site.country,
          region_id: site.region,
          province_id: site.province,
          municipality_id: site.municipality,
          barangay_id: site.barangay,
          foreign_region: site.foreign_region,
          foreign_province: site.foreign_province,
          foreign_municipality: site.foreign_municipality,
          foreign_barangay: site.foreign_barangay,
          foreign_district: site.foreign_district
        }))
      }

      if (step === 7) {
        payload = {
          step: 7,
          submission_id: this.submissionId,
          current_status: 3
        }
      }


      try {
        const res = await axios.patch(`/submissions/${this.submissionId}`, payload)
        
        console.log("Response", res);
        console.log(`Step ${step} saved`, res.data)
      } catch (err) {
        console.error(`Error saving step ${step}`, err.response?.data || err.message)
        throw err
      }
    },
    async createSubmission() {
      const payload = this.formData.step1

      try {
        const res = await axios.post('/submissions', payload)
        this.submissionId = res.data.submission_id
        console.log('Created submission with ID', this.submissionId)
      } catch (err) {
        console.error('Error creating submission', err.response?.data || err.message)
        throw err
      }
    },
    async fetchEndorsedConcepts() {
      const { data } = await axios.get('/api/concepts/endorsed/full')
      this.endorsedConcepts = Array.isArray(data) ? data : []
    },

    chooseConceptById(conceptId) {
      const found = this.endorsedConceptOptions.find(
        o => String(o.value) === String(conceptId)
      )
      this.selectedConcept = found ? found.raw : null
    },
    async saveComponentProject(conceptId) {
      console.log('[DEBUG] saveComponentProject was called with conceptId:', conceptId)
      const component = this.formData.component || {}
      const sitesRaw = window.sitesOfImplementation || []
      const sites = sitesRaw.map(s => {
        if (Number(s.country) === 177) {
          return {
            country_id: s.country ?? null,
            region_id: s.region || null,
            province_id: s.province || null,
            municipality_id: s.municipality || null,
            barangay_id: s.barangay || null,
            foreign_region: null,
            foreign_province: null,
            foreign_municipality: null,
            foreign_barangay: null,
            foreign_district: null,
          }
        }
        return {
          country_id: s.country ?? null,
          region_id: null,
          province_id: null,
          municipality_id: null,
          barangay_id: null,
          foreign_region: s.foreign_region || '',
          foreign_province: s.foreign_province || '',
          foreign_municipality: s.foreign_municipality || '',
          foreign_barangay: s.foreign_barangay || '',
          foreign_district: s.foreign_district || '',
        }
      })

      const payload = {
        ...component,
        concept_id: conceptId,
        reference_id: this.formData?.main?.submission_id || this.submissionId || this.formData?.submissionId,
        sites_of_implementation: sites,  
      }

      console.log('[DEBUG] final payload:', JSON.stringify(payload, null, 2))

      try {
        const { data } = await axios.post(
          `/component-project/saveComponentProject/${conceptId}`,
          payload
        )
        
              console.log('[DEBUG] New submission IsD received:', data.submission_id)

       if (data.lib_rows) {
        if (!this.libMap) this.libMap = {}

        if (!this.libMap[data.submission_id]) {
          this.libMap[data.submission_id] = {} // ✅ Initialize nested object
        }

        for (const row of data.lib_rows) {
          this.libMap[data.submission_id][row.cyear] = row.lib_id || row // fallback to row if lib_id is missing
        }

        console.log('[saveComponentProject] Updated libMap:', this.libMap)
      }

        if (data?.submission_id) {
          this.componentSubmissionId = data.submission_id
        }
        this.formData.component = { ...this.formData.component, ...data }
        return data
      } catch (error) {
        console.error(' Error saving component project:', error)
        throw error
      }
    }






  }
})
